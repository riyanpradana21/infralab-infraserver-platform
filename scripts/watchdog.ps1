param(
    [Parameter(Mandatory=$true)][string]$ProjectRoot,
    [int]$TimeoutSeconds = 45
)

$LifecycleDir = Join-Path $ProjectRoot "storage\app\infra-lifecycle"
$HeartbeatFile = Join-Path $LifecycleDir "heartbeat.lock"
$PidsFile = Join-Path $LifecycleDir "pids.json"
$LogFile = Join-Path $LifecycleDir "watchdog.log"

function Write-WatchdogLog($msg) {
    $ts = (Get-Date).ToString("yyyy-MM-dd HH:mm:ss")
    Add-Content -Path $LogFile -Value "[$ts] $msg" -ErrorAction SilentlyContinue
}

Write-WatchdogLog "Watchdog started (timeout=${TimeoutSeconds}s)."

while ($true) {
    Start-Sleep -Seconds 10
    if (-not (Test-Path $HeartbeatFile)) {
        Write-WatchdogLog "Heartbeat file removed cleanly. Watchdog exiting."
        break
    }

    try {
        $raw = Get-Content $HeartbeatFile -Raw | ConvertFrom-Json
        $lastBeat = [DateTime]::Parse($raw.timestamp)
        $age = ((Get-Date) - $lastBeat).TotalSeconds
        $supPid = [int]$raw.supervisor_pid
        $supAlive = $null -ne (Get-Process -Id $supPid -ErrorAction SilentlyContinue)

        if (-not $supAlive -and $age -gt $TimeoutSeconds) {
            Write-WatchdogLog "Supervisor PID $supPid missing and heartbeat stale (${age}s). Running emergency cleanup."
            if (Test-Path $PidsFile) {
                $pids = Get-Content $PidsFile -Raw | ConvertFrom-Json
                foreach ($prop in $pids.PSObject.Properties) {
                    $procId = [int]$prop.Value
                    if ($procId -gt 0 -and $procId -ne $PID) {
                        Stop-Process -Id $procId -Force -ErrorAction SilentlyContinue
                    }
                }
                Remove-Item $PidsFile -Force -ErrorAction SilentlyContinue
            }
            Push-Location $ProjectRoot
            & docker-compose -p infra-platform down --remove-orphans 2>&1 | Out-Null
            Pop-Location
            Remove-Item $HeartbeatFile -Force -ErrorAction SilentlyContinue
            Write-WatchdogLog "Cleanup complete. Watchdog exiting."
            break
        }
    } catch {
        Write-WatchdogLog "Watchdog check error: $_"
    }
}
