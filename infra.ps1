param(
    [Parameter(Position=0)][ValidateSet("up","down","status","logs","restart")][string]$Command = "status",
    [switch]$Foreground
)

$ErrorActionPreference = "Stop"
$ProjectRoot = Split-Path -Parent $MyInvocation.MyCommand.Path
$LifecycleDir = Join-Path $ProjectRoot "storage\app\infra-lifecycle"
$LogsDir = Join-Path $LifecycleDir "logs"
$PidsFile = Join-Path $LifecycleDir "pids.json"
$HeartbeatFile = Join-Path $LifecycleDir "heartbeat.lock"
$StateFile = Join-Path $LifecycleDir "state.json"
$DotEnvFile = Join-Path $ProjectRoot ".env"

$dbUsername = $null
$configuredMysqlUser = $env:INFRA_MYSQL_USER
if (Test-Path $DotEnvFile) {
    foreach ($line in Get-Content $DotEnvFile) {
        if ($line -match '^\s*(DB_USERNAME|INFRA_MYSQL_USER)\s*=\s*(.*?)\s*$') {
            $value = $matches[2].Trim().Trim('"').Trim("'")
            if ($matches[1] -eq "DB_USERNAME") {
                $dbUsername = $value
            } else {
                $configuredMysqlUser = $value
            }
        }
    }
}

if ($configuredMysqlUser -and $configuredMysqlUser -ne "root") {
    $env:INFRA_MYSQL_USER = $configuredMysqlUser
} elseif ($dbUsername -and $dbUsername -ne "root") {
    $env:INFRA_MYSQL_USER = $dbUsername
} else {
    $env:INFRA_MYSQL_USER = "infra_app"
}

New-Item -ItemType Directory -Force -Path $LifecycleDir | Out-Null
New-Item -ItemType Directory -Force -Path $LogsDir | Out-Null

function Get-ComposeCmd {
    if (Get-Command docker-compose -ErrorAction SilentlyContinue) { return "docker-compose" }
    return "docker"
}

function Invoke-Compose([string[]]$ComposeArgs) {
    $cmd = Get-ComposeCmd
    Push-Location $ProjectRoot
    try {
        if ($cmd -eq "docker-compose") {
            & docker-compose -p infra-platform @ComposeArgs
        } else {
            & docker compose -p infra-platform @ComposeArgs
        }
    } finally {
        Pop-Location
    }
}

function Test-PortFree([int]$Port) {
    $conn = Get-NetTCPConnection -LocalPort $Port -State Listen -ErrorAction SilentlyContinue
    return ($null -eq $conn)
}

function Write-State([string]$State) {
    @{ state = $State; updated_at = (Get-Date).ToString("o") } | ConvertTo-Json | Set-Content $StateFile
}

function Update-Heartbeat {
    @{ supervisor_pid = $PID; timestamp = (Get-Date).ToString("o") } | ConvertTo-Json | Set-Content $HeartbeatFile
}

function Stop-ManagedProcesses {
    if (-not (Test-Path $PidsFile)) { return }
    $pids = Get-Content $PidsFile -Raw | ConvertFrom-Json
    foreach ($name in @("scheduler", "queue", "reverb", "web", "watchdog")) {
        if ($pids.PSObject.Properties.Name -contains $name) {
            $procId = [int]$pids.$name
            if ($procId -gt 0) {
                $p = Get-Process -Id $procId -ErrorAction SilentlyContinue
                if ($p) {
                    Write-Host "  Stopping $name (PID $procId)..." -ForegroundColor Yellow
                    Stop-Process -Id $procId -Force -ErrorAction SilentlyContinue
                }
            }
        }
    }
    Remove-Item $PidsFile -Force -ErrorAction SilentlyContinue
}

function Start-Infra {
    if (Test-Path $PidsFile) {
        $existing = Get-Content $PidsFile -Raw | ConvertFrom-Json
        if ($existing.web -and (Get-Process -Id ([int]$existing.web) -ErrorAction SilentlyContinue)) {
            Write-Host "[INFO] Infra Platform is already running. Use '.\infra.ps1 status' or '.\infra.ps1 restart'." -ForegroundColor Cyan
            return
        }
    }

    Write-Host "[1/9] Verifying dependencies (PHP, Docker)..." -ForegroundColor Cyan
    if (-not (Get-Command php -ErrorAction SilentlyContinue)) { throw "PHP is required." }
    & docker info 2>&1 | Out-Null
    if ($LASTEXITCODE -ne 0) { throw "Docker daemon is not running. Start Docker Desktop first." }

    Write-Host "[2/9] Checking managed ports (8000, 8080, 3307, 2022, 8090, 8091, 8092)..." -ForegroundColor Cyan
    foreach ($port in @(8000, 8080, 3307, 2022, 8090, 8091, 8092)) {
        if (-not (Test-PortFree $port)) {
            Write-Host "  [WARN] Port $port is already in use." -ForegroundColor Yellow
        }
    }

    Write-State "starting"

    Write-Host "[3/9] Starting isolated Docker database & waiting for health..." -ForegroundColor Cyan
    Invoke-Compose @("up", "-d", "mysql")
    $healthy = $false
    for ($i = 0; $i -lt 60; $i++) {
        $status = & docker inspect --format "{{.State.Health.Status}}" infra-sim-mysql 2>$null
        if ($status -eq "healthy") { $healthy = $true; break }
        Start-Sleep -Seconds 2
    }
    if (-not $healthy) {
        Write-State "failed"
        $containerState = & docker inspect --format "{{.State.Status}}{{if .State.Health}} ({{.State.Health.Status}}){{end}}" infra-sim-mysql 2>$null
        $healthOutput = & docker inspect --format "{{range .State.Health.Log}}{{.Output}}{{end}}" infra-sim-mysql 2>$null
        Write-Host "MySQL container did not become healthy ($containerState)." -ForegroundColor Red
        if ($healthOutput) {
            Write-Host "Latest health-check output: $healthOutput" -ForegroundColor Yellow
        }
        & docker logs --tail 12 infra-sim-mysql 2>&1 | ForEach-Object { Write-Host "  $_" }
        throw "MySQL container failed to become healthy. Fix the startup error above, then rerun '.\infra.ps1 up'."
    }

    Write-Host "[4/9] Running Laravel migrations and initial seeders..." -ForegroundColor Cyan
    Push-Location $ProjectRoot
    & php artisan migrate --force
    $userCount = & php artisan tinker --execute="echo \App\Models\User::count();" 2>$null
    if ([string]::IsNullOrWhiteSpace($userCount) -or $userCount.Trim() -eq "0") {
        & php artisan db:seed --force
    }
    Pop-Location

    Write-Host "[5/9] Starting simulation services (SFTPGo, NAS, Sim-Engine)..." -ForegroundColor Cyan
    Invoke-Compose @("up", "-d", "--build", "sftpgo", "nas-service", "sim-engine")

    Write-Host "[6/9] Starting Laravel Queue, Reverb, Scheduler, and Web Server..." -ForegroundColor Cyan
    $pids = @{}

    $queueProc = Start-Process -FilePath "php" -ArgumentList "artisan queue:work --sleep=3 --tries=3" -WorkingDirectory $ProjectRoot -RedirectStandardOutput (Join-Path $LogsDir "queue.log") -RedirectStandardError (Join-Path $LogsDir "queue.err.log") -WindowStyle Hidden -PassThru
    $pids.queue = $queueProc.Id

    $reverbProc = Start-Process -FilePath "php" -ArgumentList "artisan reverb:start --host=127.0.0.1 --port=8080" -WorkingDirectory $ProjectRoot -RedirectStandardOutput (Join-Path $LogsDir "reverb.log") -RedirectStandardError (Join-Path $LogsDir "reverb.err.log") -WindowStyle Hidden -PassThru
    $pids.reverb = $reverbProc.Id

    $schedProc = Start-Process -FilePath "php" -ArgumentList "artisan schedule:work" -WorkingDirectory $ProjectRoot -RedirectStandardOutput (Join-Path $LogsDir "scheduler.log") -RedirectStandardError (Join-Path $LogsDir "scheduler.err.log") -WindowStyle Hidden -PassThru
    $pids.scheduler = $schedProc.Id

    $webProc = Start-Process -FilePath "php" -ArgumentList "artisan serve --host=127.0.0.1 --port=8000" -WorkingDirectory $ProjectRoot -RedirectStandardOutput (Join-Path $LogsDir "web.log") -RedirectStandardError (Join-Path $LogsDir "web.err.log") -WindowStyle Hidden -PassThru
    $pids.web = $webProc.Id

    Update-Heartbeat
    $watchdogScript = Join-Path $ProjectRoot "scripts\watchdog.ps1"
    $wdProc = Start-Process -FilePath "powershell" -ArgumentList "-NoProfile -ExecutionPolicy Bypass -File `"$watchdogScript`" -ProjectRoot `"$ProjectRoot`"" -WindowStyle Hidden -PassThru
    $pids.watchdog = $wdProc.Id

    $pids | ConvertTo-Json | Set-Content $PidsFile

    Write-Host "[7/9] Verifying application & simulation service health..." -ForegroundColor Cyan
    Start-Sleep -Seconds 3
    foreach ($ep in @(
        @{ Name = "Laravel App"; Url = "http://127.0.0.1:8000/up" },
        @{ Name = "NAS Service"; Url = "http://127.0.0.1:8091/health" },
        @{ Name = "Sim Engine";  Url = "http://127.0.0.1:8092/health" },
        @{ Name = "SFTPGo API";  Url = "http://127.0.0.1:8090/healthz" }
    )) {
        try {
            $r = Invoke-WebRequest -Uri $ep.Url -UseBasicParsing -TimeoutSec 5
            Write-Host ("  [OK] {0,-14} -> {1} ({2})" -f $ep.Name, $ep.Url, $r.StatusCode) -ForegroundColor Green
        } catch {
            Write-Host ("  [WARN] {0,-12} -> {1} not ready yet" -f $ep.Name, $ep.Url) -ForegroundColor Yellow
        }
    }

    Write-State "running"
    Write-Host "`n[8/9] Environment READY (SIMULATION MODE)" -ForegroundColor Green
    Write-Host "  Dashboard : http://127.0.0.1:8000"
    Write-Host "  Reverb WS : ws://127.0.0.1:8080"
    Write-Host "  SFTP      : 127.0.0.1:2022 (WebAdmin: http://127.0.0.1:8090)"
    Write-Host "  NAS API   : http://127.0.0.1:8091"
    Write-Host "  Sim Engine: http://127.0.0.1:8092"
    Write-Host "  MySQL     : 127.0.0.1:3307"

    if ($Foreground) {
        Write-Host "`nRunning in foreground supervisor mode. Press Ctrl+C to gracefully shut down..." -ForegroundColor Cyan
        try {
            while ($true) {
                Update-Heartbeat
                Start-Sleep -Seconds 10
            }
        } finally {
            Stop-Infra
        }
    }
}

function Stop-Infra {
    Write-Host "Stopping Infra & Server Terminal Platform..." -ForegroundColor Cyan
    Write-State "stopping"

    Push-Location $ProjectRoot
    try {
        & php artisan infra:close-terminals 2>$null
    } catch {}
    Pop-Location

    Stop-ManagedProcesses
    Remove-Item $HeartbeatFile -Force -ErrorAction SilentlyContinue

    Write-Host "  Stopping project-owned Docker containers..." -ForegroundColor Yellow
    Invoke-Compose @("down", "--remove-orphans")

    Write-State "stopped"
    Write-Host "[OK] Graceful shutdown complete." -ForegroundColor Green
}

function Show-Status {
    $state = if (Test-Path $StateFile) { (Get-Content $StateFile -Raw | ConvertFrom-Json).state } else { "unknown" }
    Write-Host "Platform State: $state" -ForegroundColor Cyan
    if (Test-Path $PidsFile) {
        $pids = Get-Content $PidsFile -Raw | ConvertFrom-Json
        foreach ($prop in $pids.PSObject.Properties) {
            $alive = $null -ne (Get-Process -Id ([int]$prop.Value) -ErrorAction SilentlyContinue)
            $color = if ($alive) { "Green" } else { "Red" }
            Write-Host ("  {0,-12} PID {1,-8} : {2}" -f $prop.Name, $prop.Value, ($(if ($alive) {"RUNNING"} else {"STOPPED"}))) -ForegroundColor $color
        }
    } else {
        Write-Host "  No managed PHP processes recorded." -ForegroundColor Yellow
    }
    Write-Host "`nDocker Containers:" -ForegroundColor Cyan
    Invoke-Compose @("ps")
}

function Show-Logs {
    Get-ChildItem $LogsDir -Filter "*.log" -ErrorAction SilentlyContinue | ForEach-Object {
        Write-Host "=== $($_.Name) ===" -ForegroundColor Cyan
        Get-Content $_.FullName -Tail 20
    }
    Invoke-Compose @("logs", "--tail=20")
}

switch ($Command) {
    "up"      { Start-Infra }
    "down"    { Stop-Infra }
    "status"  { Show-Status }
    "logs"    { Show-Logs }
    "restart" { Stop-Infra; Start-Infra }
}
