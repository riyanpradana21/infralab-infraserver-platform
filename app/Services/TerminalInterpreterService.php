<?php

namespace App\Services;

use App\Contracts\Infrastructure\NasProviderInterface;
use App\Models\LxcContainer;
use App\Models\MikrotikDhcpLease;
use App\Models\MikrotikFirewallRule;
use App\Models\MikrotikPppoeSession;
use App\Models\MikrotikRouter;
use App\Models\NasDevice;
use App\Models\Olt;
use App\Models\OltAlarm;
use App\Models\Onu;
use App\Models\PhysicalServer;
use App\Models\ProxmoxNode;
use App\Models\ProxmoxStorage;
use App\Models\SimulationService;
use App\Models\TerminalCommand;
use App\Models\TerminalSession;
use App\Models\VirtualMachine;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class TerminalInterpreterService
{
    private const HISTORY_LIMIT = 200;

    private const OUTPUT_LIMIT_BYTES = 12000;

    /**
     * @return array<int, string>
     */
    public static function suggestions(string $type): array
    {
        return match ($type) {
            'linux' => ['help', 'pwd', 'ls -la', 'cd /etc', 'cat /etc/os-release', 'free -h', 'df -h', 'ip addr', 'ps aux', 'systemctl list-units --type=service', 'docker ps', 'db:status', 'db:tables'],
            'proxmox' => ['help', 'pveversion -v', 'pvesm status', 'qm list', 'qm status 100', 'pct list', 'db:status', 'db:tables'],
            'mikrotik' => ['help', '/system identity print', '/system resource print', '/interface print', '/ip address print', '/ip dhcp-server lease print', '/ppp active print'],
            'olt' => ['help', 'show version', 'show pon status', 'show onu status', 'show alarm'],
            'nas' => ['help', 'storage status', 'df -h', 'ls', 'du -sh'],
            default => ['help'],
        };
    }

    public function execute(TerminalSession $session, string $rawCommand): TerminalCommand
    {
        $command = trim($rawCommand);

        if ($command === '') {
            return $this->record($session, '', '', 0);
        }

        if (Str::length($command) > 255) {
            return $this->record($session, $command, 'Error: Commands are limited to 255 characters.', 126);
        }

        if (preg_match('/[;\r\n`|]/u', $command) === 1 || str_contains($command, '&&') || str_contains($command, '$(')) {
            return $this->record($session, $command, 'Error: Shell chaining, pipelines, and subshells are disabled in the simulation terminal.', 126);
        }

        $session->update(['last_activity_at' => now()]);
        $parts = $this->parseArguments($command);
        $baseCommand = Str::lower($parts[0] ?? '');
        $arguments = array_slice($parts, 1);

        if (in_array($baseCommand, ['help', '?'], true)) {
            return $this->record($session, $command, $this->helpText($session->target_type), 0);
        }

        if (in_array($baseCommand, ['db:status', 'db:tables', 'db:count', 'history'], true)) {
            [$output, $exitCode] = $this->handleCommonCommand($session, $baseCommand, $arguments);

            return $this->record($session, $command, $output, $exitCode);
        }

        [$output, $exitCode] = match ($session->target_type) {
            'linux' => $this->handleLinux($session, $parts),
            'proxmox' => $this->handleProxmox($session, $parts),
            'mikrotik' => $this->handleMikrotik($session, $command),
            'olt' => $this->handleOlt($session, $command, $parts),
            'nas' => $this->handleNas($session, $command, $parts),
            default => ["Unsupported environment: {$session->target_type}", 1],
        };

        return $this->record($session, $command, $output, $exitCode);
    }

    /**
     * @param  array<int, string>  $parts
     * @return array{string, int}
     */
    private function handleCommonCommand(TerminalSession $session, string $command, array $parts): array
    {
        if ($command === 'db:status') {
            $connection = DB::connection();
            $driver = $connection->getPdo()->getAttribute(\PDO::ATTR_DRIVER_NAME);
            $version = match ($driver) {
                'mysql' => DB::selectOne('SELECT VERSION() AS version')?->version,
                'sqlite' => DB::selectOne('SELECT sqlite_version() AS version')?->version,
                'pgsql' => DB::selectOne('SELECT version() AS version')?->version,
                default => 'unavailable',
            };

            return [sprintf("Connection: %s\nDatabase: %s\nDriver: %s\nVersion: %s", $connection->getName(), $connection->getDatabaseName(), $driver, $version ?? 'unavailable'), 0];
        }

        if ($command === 'db:tables') {
            $tables = Schema::getTableListing(null, false);

            return [$tables === [] ? 'No tables found.' : implode("\n", $tables), 0];
        }

        if ($command === 'db:count') {
            $table = $parts[0] ?? null;
            if ($table === null || count($parts) !== 1) {
                return ['Usage: db:count <table>', 2];
            }

            if (! in_array($table, Schema::getTableListing(null, false), true)) {
                return ["Table not found: {$table}", 1];
            }

            return [sprintf('%s: %d rows', $table, DB::table($table)->count()), 0];
        }

        $commands = $session->commands()->latest('id')->limit(20)->get()->reverse()->values();

        return [
            $commands->isEmpty()
                ? 'No command history.'
                : $commands->map(fn (TerminalCommand $entry): string => sprintf('%d  %s', $entry->id, $entry->command))->implode("\n"),
            0,
        ];
    }

    /**
     * @param  array<int, string>  $parts
     * @return array{string, int}
     */
    private function handleLinux(TerminalSession $session, array $parts): array
    {
        $server = $session->target_id ? PhysicalServer::find($session->target_id) : PhysicalServer::first();
        $base = Str::lower($parts[0] ?? '');
        $arguments = array_slice($parts, 1);

        return match ($base) {
            'pwd' => [$session->current_directory ?: '/root', 0],
            'cd' => $this->changeDir($session, $arguments[0] ?? '/root'),
            'ls' => $this->listDirectory($session, $arguments),
            'cat' => $this->readFiles($session, $server, $arguments),
            'grep' => $this->searchFile($session, $server, $arguments),
            'head' => $this->readFileLines($session, $server, $arguments, true),
            'tail' => $this->readFileLines($session, $server, $arguments, false),
            'wc' => $this->countFile($session, $server, $arguments),
            'whoami' => ['root', 0],
            'id' => ['uid=0(root) gid=0(root) groups=0(root)', 0],
            'date' => [now()->format('D M j H:i:s T Y'), 0],
            'echo' => [implode(' ', $arguments), 0],
            'hostname' => [$server?->hostname ?? 'sim-linux.local', 0],
            'uname' => [$this->unameOutput($server, $arguments), 0],
            'uptime' => [$this->uptimeOutput($server), 0],
            'free' => [$this->freeOutput($server, $arguments), 0],
            'df' => [$this->diskOutput($server, $arguments), 0],
            'top' => [$this->topOutput($server), 0],
            'ip' => $this->ipOutput($server, $arguments),
            'ss' => $this->socketOutput($arguments),
            'ps' => $this->processOutput($arguments),
            'systemctl' => $this->systemctl($arguments),
            'docker' => $this->dockerInventory($arguments),
            'mysql' => $this->mysqlCommand($arguments),
            default => ["bash: {$base}: command not allowed or not found. Type 'help' for supported simulation commands.", 127],
        };
    }

    /**
     * @param  array<int, string>  $parts
     * @return array{string, int}
     */
    private function handleProxmox(TerminalSession $session, array $parts): array
    {
        $base = Str::lower($parts[0] ?? '');
        $arguments = array_slice($parts, 1);

        if ($base === 'pveversion' && (count($arguments) === 0 || $arguments === ['-v'])) {
            $node = $session->target_id ? ProxmoxNode::find($session->target_id) : ProxmoxNode::first();
            $version = $node?->pve_version ?? 'pve-manager/8.3.2';

            return [$arguments === ['-v']
                ? "proxmox-ve: {$version}\npve-manager: {$version}\n".'kernel: 6.8.12-2-pve [SIMULATION]'
                : "{$version} (running kernel: 6.8.12-2-pve) [SIMULATION]", 0];
        }

        if ($base === 'pvesm' && ($arguments === ['status'] || $arguments === ['status', '--content'])) {
            $lines = ['Name             Type     Status       Total       Used  Available        %'];
            foreach (ProxmoxStorage::query()->limit(100)->get() as $storage) {
                $available = max(0, $storage->total_gb - $storage->used_gb);
                $percentage = $storage->total_gb > 0 ? round(($storage->used_gb / $storage->total_gb) * 100, 1) : 0;
                $lines[] = sprintf('%-16s %-8s %-10s %8dG %8dG %10dG %6.1f%%', $storage->name, $storage->type, $storage->status, $storage->total_gb, $storage->used_gb, $available, $percentage);
            }

            return [implode("\n", $lines), 0];
        }

        if ($base === 'qm' && ($arguments === ['list'] || ($arguments[0] ?? null) === 'status' || ($arguments[0] ?? null) === 'config')) {
            return $this->virtualMachineCommand($arguments);
        }

        if ($base === 'pct' && ($arguments === ['list'] || in_array($arguments[0] ?? '', ['status', 'config'], true))) {
            return $this->containerCommand($arguments);
        }

        return ["Proxmox sim shell: unsupported command '{$parts[0]}'. Type 'help' for supported commands.", 127];
    }

    /**
     * @param  array<int, string>  $arguments
     * @return array{string, int}
     */
    private function virtualMachineCommand(array $arguments): array
    {
        if ($arguments === ['list']) {
            $lines = ['      VMID NAME                 STATUS     MEM(MB)    BOOTDISK(GB) PID'];
            foreach (VirtualMachine::query()->limit(100)->get() as $vm) {
                $lines[] = sprintf('%10d %-20s %-10s %-10d %-12d %s', $vm->vmid, $vm->name, $vm->status, $vm->memory_mb, $vm->disk_gb, $vm->status === 'running' ? 1000 + $vm->vmid : 0);
            }

            return [implode("\n", $lines), 0];
        }

        if (count($arguments) !== 2 || ! ctype_digit($arguments[1])) {
            return ['Usage: qm status <vmid> | qm config <vmid>', 2];
        }

        $vm = VirtualMachine::where('vmid', (int) $arguments[1])->first();
        if (! $vm) {
            return ["VM not found: {$arguments[1]}", 1];
        }

        if ($arguments[0] === 'status') {
            return ["status: {$vm->status}", 0];
        }

        return [sprintf("name: %s\ncores: %d\nmemory: %d MiB\nbootdisk: %d GiB\nip: %s\nstatus: %s", $vm->name, $vm->cpu_cores, $vm->memory_mb, $vm->disk_gb, $vm->ip_address ?? 'none', $vm->status), 0];
    }

    /**
     * @param  array<int, string>  $arguments
     * @return array{string, int}
     */
    private function containerCommand(array $arguments): array
    {
        if ($arguments === ['list']) {
            $lines = ['VMID       Status     Lock         Name'];
            foreach (LxcContainer::query()->limit(100)->get() as $container) {
                $lines[] = sprintf('%-10d %-10s %-12s %s', $container->ctid, $container->status, '', $container->hostname);
            }

            return [implode("\n", $lines), 0];
        }

        if (count($arguments) !== 2 || ! ctype_digit($arguments[1])) {
            return ['Usage: pct status <ctid> | pct config <ctid>', 2];
        }

        $container = LxcContainer::where('ctid', (int) $arguments[1])->first();
        if (! $container) {
            return ["Container not found: {$arguments[1]}", 1];
        }

        if ($arguments[0] === 'status') {
            return ["status: {$container->status}", 0];
        }

        return [sprintf("hostname: %s\ncores: %d\nmemory: %d MiB\ndisk: %d GiB\nip: %s\nstatus: %s", $container->hostname, $container->cpu_cores, $container->memory_mb, $container->disk_gb, $container->ip_address ?? 'none', $container->status), 0];
    }

    private function handleMikrotik(TerminalSession $session, string $command): array
    {
        $router = $session->target_id ? MikrotikRouter::find($session->target_id) : MikrotikRouter::first();
        $lower = Str::lower($command);

        if ($lower === '/system identity print') {
            return ['name: '.($router?->identity ?? 'core-gw-jkt-01'), 0];
        }

        if ($lower === '/system resource print') {
            return [sprintf("uptime: %ds\nversion: %s\ncpu-load: %.1f%%\ntotal-memory: %dMiB\nfree-memory: %dMiB\nboard-name: %s", $router?->uptime_seconds ?? 86400, $router?->routeros_version ?? '7.16.2', $router?->cpu_usage_percent ?? 15.0, $router?->ram_total_mb ?? 4096, ($router?->ram_total_mb ?? 4096) - ($router?->ram_used_mb ?? 1024), $router?->model ?? 'CCR2116'), 0];
        }

        if (in_array($lower, ['/interface print', '/interface print detail'], true)) {
            $lines = ['Flags: R - RUNNING; X - DISABLED', 'Columns: NAME, TYPE, MTU, RX-MBPS, TX-MBPS'];
            foreach ($router?->interfaces ?? [] as $index => $interface) {
                $lines[] = sprintf('%d %s %-18s %-12s %d  %.1f  %.1f', $index, $interface->running ? 'R' : 'X', $interface->name, $interface->type, $interface->mtu, $interface->rx_mbps, $interface->tx_mbps);
            }

            return [implode("\n", $lines), 0];
        }

        if ($lower === '/ip address print') {
            $lines = ['Columns: ADDRESS, NETWORK, INTERFACE'];
            foreach ($router?->ipAddresses ?? [] as $index => $ip) {
                $lines[] = sprintf('%d %s  %s  %s', $index, $ip->address, $ip->network, $ip->interface_name);
            }

            return [implode("\n", $lines), 0];
        }

        if ($lower === '/ip dhcp-server lease print') {
            $lines = ['Columns: ADDRESS, MAC-ADDRESS, HOST-NAME, STATUS'];
            foreach (MikrotikDhcpLease::where('mikrotik_router_id', $router?->id)->limit(100)->get() as $lease) {
                $lines[] = sprintf('%-16s %-19s %-24s %s', $lease->ip_address, $lease->mac_address, $lease->host_name ?? $lease->server_name, $lease->status);
            }

            return [implode("\n", $lines), 0];
        }

        if ($lower === '/ppp active print') {
            $lines = ['Columns: NAME, SERVICE, CALLER-ID, ADDRESS, UPTIME'];
            foreach (MikrotikPppoeSession::where('mikrotik_router_id', $router?->id)->where('status', 'active')->limit(100)->get() as $session) {
                $lines[] = sprintf('%-22s %-10s %-19s %-16s %ds', $session->username, $session->service, $session->caller_id, $session->ip_address, $session->uptime_seconds);
            }

            return [implode("\n", $lines), 0];
        }

        if (in_array($lower, ['/ip firewall filter print', '/ip firewall nat print'], true)) {
            $ruleType = str_ends_with($lower, 'nat print') ? 'nat' : 'filter';
            $lines = ['Flags: X - DISABLED', 'Columns: CHAIN, ACTION, PROTOCOL, DST-PORT, COMMENT'];
            foreach (MikrotikFirewallRule::where('mikrotik_router_id', $router?->id)->where('rule_type', $ruleType)->limit(100)->get() as $index => $rule) {
                $lines[] = sprintf('%d %s %-10s %-8s %-8s %s', $index, $rule->disabled ? 'X' : '', $rule->chain, $rule->action, $rule->protocol ?? 'any', $rule->dst_port ?? 'any');
            }

            return [implode("\n", $lines), 0];
        }

        return ["bad command name {$command}. Type 'help' for supported commands.", 127];
    }

    /**
     * @param  array<int, string>  $parts
     * @return array{string, int}
     */
    private function handleOlt(TerminalSession $session, string $command, array $parts): array
    {
        $olt = $session->target_id ? Olt::find($session->target_id) : Olt::first();
        $lower = Str::lower($command);

        if ($lower === 'show version') {
            return [sprintf("OLT: %s (%s %s)\nFirmware: %s\nTemperature: %.1fC\nUptime: %ds [SIMULATION]", $olt?->name ?? 'olt-01', $olt?->vendor ?? 'Huawei', $olt?->model ?? 'MA5800', $olt?->firmware_version ?? 'V100R022', $olt?->temperature_c ?? 38.5, $olt?->uptime_seconds ?? 86400), 0];
        }

        if ($lower === 'show pon status') {
            $lines = ['PORT      TECH   STATUS  TX(dBm)  UTIL(%)'];
            foreach ($olt?->ponPorts ?? [] as $port) {
                $lines[] = sprintf('%-9s %-6s %-7s %6.2f   %5.1f%%', $port->port_name, $port->technology, $port->status, $port->tx_power_dbm, $port->utilization_percent);
            }

            return [implode("\n", $lines), 0];
        }

        if (in_array($lower, ['show onu status', 'show onu status all'], true)) {
            $lines = ['IDX  SERIAL         CUSTOMER              STATUS   RX(dBm)'];
            foreach (Onu::where('olt_id', $olt?->id)->limit(200)->get() as $onu) {
                $lines[] = sprintf('%-4d %-14s %-21s %-8s %6.2f', $onu->onu_index, $onu->serial_number, Str::limit((string) $onu->customer_name, 20, ''), $onu->status, $onu->rx_power_dbm);
            }

            return [implode("\n", $lines), 0];
        }

        if ($lower === 'show alarm') {
            $alarms = OltAlarm::where('olt_id', $olt?->id)->where('is_resolved', false)->limit(100)->get();
            if ($alarms->isEmpty()) {
                return ['No active OLT alarms.', 0];
            }

            return [$alarms->map(fn (OltAlarm $alarm): string => "[{$alarm->severity}] {$alarm->alarm_code}: {$alarm->message}")->implode("\n"), 0];
        }

        if ($lower === 'show onu' && isset($parts[2]) && ctype_digit($parts[2])) {
            $onu = Onu::where('olt_id', $olt?->id)->where('onu_index', (int) $parts[2])->first();
            if (! $onu) {
                return ["ONU not found: {$parts[2]}", 1];
            }

            return [sprintf("index: %d\nserial: %s\ncustomer: %s\nstatus: %s\nRX power: %.2f dBm\nsignal: %s", $onu->onu_index, $onu->serial_number, $onu->customer_name, $onu->status, $onu->rx_power_dbm, $onu->signal_quality), 0];
        }

        return ["Unknown OLT CLI command '{$command}'. Type 'help' for supported commands.", 127];
    }

    /**
     * @param  array<int, string>  $parts
     * @return array{string, int}
     */
    private function handleNas(TerminalSession $session, string $command, array $parts): array
    {
        $nas = $session->target_id ? NasDevice::find($session->target_id) : NasDevice::first();
        $lower = Str::lower($command);

        if ($lower === 'df -h' || $lower === 'df') {
            $lines = ['Pool             RAID    Size    Used   Status'];
            foreach ($nas?->storagePools ?? [] as $pool) {
                $lines[] = sprintf('%-16s %-7s %5dG  %5dG  %s', $pool->name, $pool->raid_type, $pool->total_gb, $pool->used_gb, $pool->status);
            }

            return [implode("\n", $lines), 0];
        }

        if (in_array($lower, ['ls', 'ls -l', 'ls -la', 'ls -al'], true)) {
            if (! $nas) {
                return ['NAS device is not configured.', 1];
            }

            $items = app(NasProviderInterface::class)->listFiles($nas);
            $names = array_map(fn (array $item): string => ($item['type'] === 'directory' ? '[DIR] ' : '      ').$item['name'], $items);

            return [implode("\n", $names) ?: '(empty)', 0];
        }

        if ($lower === 'du -sh') {
            $used = $nas?->storagePools()->sum('used_gb') ?? 0;

            return ["{$used}G\t/nas-storage", 0];
        }

        if ($lower === 'storage status') {
            return [sprintf("NAS: %s (%s)\nStatus: %s | Health: %s | Temp: %.1fC", $nas?->name ?? 'nas-01', $nas?->model ?? 'SimNAS', $nas?->status ?? 'online', $nas?->health_status ?? 'healthy', $nas?->temperature_c ?? 35.0), 0];
        }

        return ["NAS restricted shell: unsupported '{$command}'. Type 'help' for supported commands.", 127];
    }

    /**
     * @param  array<int, string>  $arguments
     * @return array{string, int}
     */
    private function listDirectory(TerminalSession $session, array $arguments): array
    {
        $showHidden = false;
        $longFormat = false;
        $path = $session->current_directory ?: '/root';

        foreach ($arguments as $argument) {
            if (str_starts_with($argument, '-') && $argument !== '-') {
                foreach (str_split(substr($argument, 1)) as $flag) {
                    if ($flag === 'a' || $flag === 'A') {
                        $showHidden = true;
                    } elseif ($flag === 'l') {
                        $longFormat = true;
                    } elseif ($flag !== 'h' && $flag !== '1' && $flag !== 'F') {
                        return ["ls: invalid option -- '{$flag}'", 2];
                    }

                    continue;
                }

                continue;
            }

            $path = $argument;
        }

        $path = $this->resolvePath($session->current_directory ?: '/root', $path);
        $entries = $this->directoryEntries($path);

        if ($entries === null) {
            if ($this->fileContents(null, $path) !== null) {
                return [basename($path), 0];
            }

            return ["ls: cannot access '{$path}': No such file or directory", 2];
        }

        if (! $showHidden) {
            $entries = array_values(array_filter($entries, fn (string $entry): bool => ! str_starts_with($entry, '.')));
        }

        if (! $longFormat) {
            return [$entries === [] ? '' : implode('  ', $entries), 0];
        }

        $lines = ['total '.count($entries)];
        foreach ($entries as $entry) {
            $isDirectory = $this->directoryEntries($this->resolvePath($path, $entry)) !== null;
            $lines[] = sprintf('%s 1 root root %8d Dec 20 17:00 %s', $isDirectory ? 'drwxr-xr-x' : '-rw-r--r--', $isDirectory ? 4096 : 512, $entry);
        }

        return [implode("\n", $lines), 0];
    }

    /**
     * @return array<int, string>|null
     */
    private function directoryEntries(string $path): ?array
    {
        return match ($path) {
            '/' => ['bin', 'dev', 'etc', 'home', 'opt', 'proc', 'root', 'run', 'srv', 'tmp', 'usr', 'var'],
            '/bin' => ['bash', 'cat', 'cd', 'cp', 'df', 'echo', 'free', 'grep', 'head', 'ip', 'ls', 'ps', 'tail', 'uname', 'uptime', 'wc'],
            '/etc' => ['hosts', 'hostname', 'infra', 'os-release', 'resolv.conf'],
            '/etc/infra' => ['services'],
            '/home' => ['operator'],
            '/home/operator' => ['backups', 'configs', 'telemetry'],
            '/opt' => ['infralab'],
            '/opt/infralab' => ['README.txt', 'services'],
            '/proc' => ['cpuinfo', 'meminfo', 'uptime'],
            '/root' => ['.bashrc', '.profile', 'backups', 'configs', 'scripts', 'telemetry'],
            '/root/backups', '/home/operator/backups' => ['database', 'daily'],
            '/root/configs', '/home/operator/configs' => ['app.conf', 'network.conf'],
            '/root/scripts' => ['health-check.sh', 'sync-storage.sh'],
            '/root/telemetry', '/home/operator/telemetry' => ['cpu.csv', 'memory.csv'],
            '/run' => ['lock', 'systemd'],
            '/srv' => ['nas'],
            '/srv/nas' => ['shared', 'snapshots'],
            '/tmp' => [],
            '/usr' => ['bin', 'local', 'share'],
            '/usr/bin' => ['docker', 'mysql', 'php', 'systemctl'],
            '/usr/local' => ['bin'],
            '/usr/local/bin' => ['artisan'],
            '/usr/share' => ['doc'],
            '/usr/share/doc' => ['infralab'],
            '/var' => ['cache', 'lib', 'log', 'tmp'],
            '/var/cache', '/var/tmp' => [],
            '/var/lib' => ['mysql', 'systemd'],
            '/var/lib/mysql' => ['data'],
            '/var/lib/mysql/data' => ['InnoDB', 'infra_platform'],
            '/var/lib/systemd' => ['catalog'],
            '/var/lib/systemd/catalog' => [],
            '/var/log' => ['auth.log', 'infra.log', 'syslog'],
            default => null,
        };
    }

    private function resolvePath(string $currentDirectory, string $target): string
    {
        $path = str_starts_with($target, '/') ? $target : "{$currentDirectory}/{$target}";
        $segments = [];

        foreach (explode('/', $path) as $segment) {
            if ($segment === '' || $segment === '.') {
                continue;
            }

            if ($segment === '..') {
                array_pop($segments);

                continue;
            }

            $segments[] = $segment;
        }

        return '/'.implode('/', $segments);
    }

    private function changeDir(TerminalSession $session, string $target): array
    {
        $path = $this->resolvePath($session->current_directory ?: '/root', $target);

        if ($this->directoryEntries($path) === null) {
            return ["bash: cd: {$target}: No such file or directory", 1];
        }

        $session->update(['current_directory' => $path]);

        return ['', 0];
    }

    /**
     * @param  array<int, string>  $arguments
     * @return array{string, int}
     */
    private function readFiles(TerminalSession $session, ?PhysicalServer $server, array $arguments): array
    {
        if ($arguments === []) {
            return ['Usage: cat <file> [file ...]', 2];
        }

        $contents = [];
        foreach ($arguments as $path) {
            $resolvedPath = str_starts_with($path, '/') ? $path : $this->resolvePath($session->current_directory ?: '/root', $path);
            $content = $this->fileContents($server, $resolvedPath);

            if ($content === null) {
                return ["cat: {$path}: No such file or directory", 1];
            }

            $contents[] = $content;
        }

        return [implode("\n", $contents), 0];
    }

    /**
     * @param  array<int, string>  $arguments
     * @return array{string, int}
     */
    private function searchFile(TerminalSession $session, ?PhysicalServer $server, array $arguments): array
    {
        $caseInsensitive = false;
        if (($arguments[0] ?? null) === '-i') {
            $caseInsensitive = true;
            array_shift($arguments);
        }

        if (count($arguments) !== 2) {
            return ['Usage: grep [-i] <text> <file>', 2];
        }

        [$needle, $path] = $arguments;
        $resolvedPath = str_starts_with($path, '/') ? $path : $this->resolvePath($session->current_directory ?: '/root', $path);
        $content = $this->fileContents($server, $resolvedPath);
        if ($content === null) {
            return ["grep: {$path}: No such file or directory", 2];
        }

        $lines = array_filter(
            preg_split('/\r\n|\r|\n/', $content) ?: [],
            fn (string $line): bool => $caseInsensitive
                ? stripos($line, $needle) !== false
                : str_contains($line, $needle),
        );

        return [$lines === [] ? '' : implode("\n", $lines), $lines === [] ? 1 : 0];
    }

    /**
     * @param  array<int, string>  $arguments
     * @return array{string, int}
     */
    private function readFileLines(TerminalSession $session, ?PhysicalServer $server, array $arguments, bool $firstLines): array
    {
        $lineCount = 10;
        if (($arguments[0] ?? null) === '-n') {
            if (! isset($arguments[1]) || ! ctype_digit($arguments[1])) {
                return ['Line count must be a positive number.', 2];
            }

            $lineCount = min(100, max(1, (int) $arguments[1]));
            array_splice($arguments, 0, 2);
        }

        if (count($arguments) !== 1) {
            return [sprintf('Usage: %s [-n count] <file>', $firstLines ? 'head' : 'tail'), 2];
        }

        $path = $arguments[0];
        $resolvedPath = str_starts_with($path, '/') ? $path : $this->resolvePath($session->current_directory ?: '/root', $path);
        $content = $this->fileContents($server, $resolvedPath);
        if ($content === null) {
            return [sprintf('%s: %s: No such file or directory', $firstLines ? 'head' : 'tail', $path), 1];
        }

        $lines = preg_split('/\r\n|\r|\n/', $content) ?: [];
        $selectedLines = $firstLines ? array_slice($lines, 0, $lineCount) : array_slice($lines, -$lineCount);

        return [implode("\n", $selectedLines), 0];
    }

    /**
     * @param  array<int, string>  $arguments
     * @return array{string, int}
     */
    private function countFile(TerminalSession $session, ?PhysicalServer $server, array $arguments): array
    {
        if (count($arguments) !== 1) {
            return ['Usage: wc <file>', 2];
        }

        $path = $arguments[0];
        $resolvedPath = str_starts_with($path, '/') ? $path : $this->resolvePath($session->current_directory ?: '/root', $path);
        $content = $this->fileContents($server, $resolvedPath);
        if ($content === null) {
            return ["wc: {$path}: No such file or directory", 1];
        }

        $lines = $content === '' ? 0 : substr_count($content, "\n") + 1;
        $words = preg_split('/\s+/u', trim($content), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return [sprintf('%d %d %d %s', $lines, count($words), mb_strlen($content), $path), 0];
    }

    private function fileContents(?PhysicalServer $server, string $path): ?string
    {
        $hostname = $server?->hostname ?? 'sim-linux.local';
        $memoryTotal = ($server?->ram_total_gb ?? 128) * 1024;
        $memoryUsed = ($server?->ram_used_gb ?? 64) * 1024;

        return match ($path) {
            '/etc/hostname' => $hostname,
            '/etc/os-release' => sprintf("NAME=\"%s\"\nID=ubuntu\nVERSION_ID=\"24.04\"\nPRETTY_NAME=\"%s 24.04 LTS (Simulation)\"", $server?->os_name ?? 'Ubuntu', $server?->os_name ?? 'Ubuntu'),
            '/etc/hosts' => "127.0.0.1 localhost\n127.0.1.1 {$hostname}\n::1 localhost ip6-localhost ip6-loopback",
            '/etc/resolv.conf' => "nameserver 10.10.0.53\nsearch sim.local",
            '/etc/infra/services' => $this->systemctlOutput(),
            '/opt/infralab/README.txt' => "InfraLab infrastructure simulation.\nUse help to see available read-only commands.",
            '/opt/infralab/services' => $this->systemctlOutput(),
            '/proc/meminfo' => sprintf("MemTotal:       %d kB\nMemFree:        %d kB\nMemAvailable:   %d kB\nSwapTotal:      0 kB\nSwapFree:       0 kB", $memoryTotal * 1024, ($memoryTotal - $memoryUsed) * 1024, ($memoryTotal - $memoryUsed) * 900),
            '/proc/cpuinfo' => sprintf("processor\t: 0\nmodel name\t: Simulated %s\ncpu cores\t: %d\ncpu MHz\t\t: 2800.000", $server?->model ?? 'x86_64 CPU', $server?->cpus()->count() ?: 8),
            '/proc/uptime' => (string) ($server?->uptime_seconds ?? 86400).'.00 12345.00',
            '/var/log/infra.log' => $this->serverLog($server),
            '/var/log/syslog' => "[simulated] {$hostname} system services are managed by InfraLab.\n[simulated] No host system log is exposed.",
            '/var/log/auth.log' => '[simulated] Authentication events are available in the Activity Logs page.',
            '/root/.bashrc', '/root/.profile' => '# InfraLab simulated shell profile',
            '/root/configs/app.conf', '/home/operator/configs/app.conf' => "environment=simulation\nterminal=restricted\nhistory_limit=".self::HISTORY_LIMIT,
            '/root/configs/network.conf', '/home/operator/configs/network.conf' => 'management_ip='.($server?->management_ip ?? '10.10.1.11')."\nnetwork=10.10.1.0/24",
            '/root/scripts/health-check.sh' => "#!/bin/sh\n# Simulation command preview only\nsystemctl status",
            '/root/scripts/sync-storage.sh' => "#!/bin/sh\n# Simulation command preview only\ndf -h",
            '/root/telemetry/cpu.csv', '/home/operator/telemetry/cpu.csv' => "time,cpu_percent\nnow,".($server?->cpu_usage_percent ?? 20),
            '/root/telemetry/memory.csv', '/home/operator/telemetry/memory.csv' => "time,used_gb,total_gb\nnow,".($server?->ram_used_gb ?? 64).','.($server?->ram_total_gb ?? 128),
            default => null,
        };
    }

    private function serverLog(?PhysicalServer $server): string
    {
        $logs = $server?->logs ?? [];
        if ($logs === []) {
            return '[simulated] No recent server log entries.';
        }

        return collect($logs)->take(-50)->map(
            fn (mixed $entry): string => is_scalar($entry) ? (string) $entry : json_encode($entry, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
        )->implode("\n");
    }

    private function unameOutput(?PhysicalServer $server, array $arguments): string
    {
        if ($arguments === ['-r']) {
            return '6.8.0-45-generic';
        }

        if ($arguments === ['-s']) {
            return 'Linux';
        }

        if ($arguments === ['-m']) {
            return 'x86_64';
        }

        if ($arguments !== [] && ! in_array($arguments, [['-a'], ['-sr'], ['-snr']], true)) {
            return 'uname: supported options: -a, -s, -r, -m';
        }

        return 'Linux '.($server?->hostname ?? 'sim-linux').' 6.8.0-45-generic #45-Ubuntu SMP x86_64 GNU/Linux';
    }

    private function uptimeOutput(?PhysicalServer $server): string
    {
        $seconds = $server?->uptime_seconds ?? 86400;
        $days = intdiv($seconds, 86400);
        $hours = intdiv($seconds % 86400, 3600);
        $minutes = intdiv($seconds % 3600, 60);

        return sprintf('%s up %d days, %02d:%02d, 1 user, load average: %.2f, 0.35, 0.28', now()->format('H:i:s'), $days, $hours, $minutes, ($server?->cpu_usage_percent ?? 20) / 100);
    }

    private function freeOutput(?PhysicalServer $server, array $arguments): string
    {
        $totalMb = ($server?->ram_total_gb ?? 128) * 1024;
        $usedMb = ($server?->ram_used_gb ?? 64) * 1024;
        $freeMb = max(0, $totalMb - $usedMb);

        if (in_array('-h', $arguments, true)) {
            return sprintf("               total        used        free      shared  buff/cache   available\nMem:           %dGi        %dGi        %dGi       128Mi        12Gi        %dGi\nSwap:             0B          0B          0B", intdiv($totalMb, 1024), intdiv($usedMb, 1024), intdiv($freeMb, 1024), intdiv($freeMb, 1024));
        }

        if ($arguments !== [] && ! in_array($arguments, [['-m'], ['-g'], ['-b']], true)) {
            return 'free: supported options: -m, -g, -h';
        }

        if ($arguments === ['-g']) {
            $totalMb = intdiv($totalMb, 1024);
            $usedMb = intdiv($usedMb, 1024);
            $freeMb = intdiv($freeMb, 1024);
        } elseif ($arguments === ['-b']) {
            $totalMb *= 1024 * 1024;
            $usedMb *= 1024 * 1024;
            $freeMb *= 1024 * 1024;
        }

        return sprintf("               total        used        free      shared  buff/cache   available\nMem:          %6d      %6d      %6d         128       12400      %6d\nSwap:             0           0           0", $totalMb, $usedMb, $freeMb, $freeMb);
    }

    private function diskOutput(?PhysicalServer $server, array $arguments): string
    {
        if ($arguments !== [] && ! in_array($arguments, [['-h'], ['-H'], ['-T'], ['-Th']], true)) {
            return 'df: supported options: -h, -H, -T';
        }

        $lines = ['Filesystem      Size  Used Avail Use% Mounted on'];
        foreach ($server?->disks()->limit(20)->get() ?? collect() as $disk) {
            $size = (int) ($disk->capacity_gb ?? 0);
            if ($size > 0) {
                $used = (int) round($size * (($disk->used_percent ?? 0) / 100));
                $lines[] = sprintf('%-15s %4dG  %4dG  %4dG  %3d%% %s', $disk->device_name ?? '/dev/sda', $size, $used, max(0, $size - $used), $disk->used_percent ?? 0, '/');
            }
        }

        if (count($lines) === 1) {
            $lines[] = '/dev/nvme0n1p2  1.8T  760G  1.0T  42% /';
            $lines[] = 'tmpfs            64G  1.2G   63G   2% /dev/shm';
        }

        return implode("\n", $lines);
    }

    private function topOutput(?PhysicalServer $server): string
    {
        return sprintf('top - %s up %d days, CPU: %.1f%% us, Mem: %dG/%dG used (SIMULATED)', now()->format('H:i:s'), intdiv($server?->uptime_seconds ?? 86400, 86400), $server?->cpu_usage_percent ?? 22.0, $server?->ram_used_gb ?? 64, $server?->ram_total_gb ?? 128);
    }

    /**
     * @param  array<int, string>  $arguments
     * @return array{string, int}
     */
    private function ipOutput(?PhysicalServer $server, array $arguments): array
    {
        $mode = $arguments[0] ?? 'addr';
        if ($mode === '-br') {
            $mode = $arguments[1] ?? 'addr';
        }

        if (! in_array($mode, ['addr', 'address', 'a', 'link', 'route', '-br'], true)) {
            return ["ip: unsupported object '{$mode}'. Try: ip addr, ip -br addr, ip link, ip route", 2];
        }

        if ($mode === 'route') {
            return ['default via 10.10.1.1 dev eno1 proto static metric 100', 0];
        }

        $interfaces = $server?->networkInterfaces()->limit(50)->get() ?? collect();
        if (in_array($mode, ['link', '-br'], true)) {
            $lines = [];
            foreach ($interfaces as $index => $interface) {
                $lines[] = sprintf('%d: %s: <%s> mtu %d', $index + 1, $interface->name, $interface->link_status === 'up' ? 'BROADCAST,MULTICAST,UP,LOWER_UP' : 'BROADCAST,MULTICAST', 1500);
            }

            return [$lines === [] ? '1: lo: <LOOPBACK,UP> mtu 65536' : implode("\n", $lines), 0];
        }

        $lines = ['1: lo: <LOOPBACK,UP> mtu 65536', '    inet 127.0.0.1/8 scope host lo'];
        if ($interfaces->isNotEmpty()) {
            foreach ($interfaces as $index => $interface) {
                $address = $interface->ip_address ?? ($index === 0 ? $server?->management_ip : null);
                $lines[] = sprintf('%d: %s: <BROADCAST,MULTICAST,UP,LOWER_UP> mtu %d', $index + 2, $interface->name, $interface->mtu ?? 1500);
                if ($address) {
                    $lines[] = "    inet {$address}/24 scope global {$interface->name}";
                }
            }
        } else {
            $lines[] = '2: eno1: <BROADCAST,MULTICAST,UP> mtu 1500';
            $lines[] = '    inet '.($server?->management_ip ?? '10.10.1.11').'/24 scope global eno1';
        }

        return [implode("\n", $lines), 0];
    }

    /**
     * @param  array<int, string>  $arguments
     * @return array{string, int}
     */
    private function socketOutput(array $arguments): array
    {
        if ($arguments !== [] && ! in_array($arguments, [['-tuln'], ['-tulpn'], ['-l'], ['-tulpen']], true)) {
            return ['ss: supported options: -tuln, -tulpn, -tulpen', 2];
        }

        $lines = ['Netid State  Recv-Q Send-Q Local Address:Port   Peer Address:Port Process'];
        foreach (SimulationService::query()->whereNotNull('port')->orderBy('port')->limit(50)->get() as $service) {
            $lines[] = sprintf('tcp   LISTEN 0      128    127.0.0.1:%-6d 0.0.0.0:* users:(("%s",pid=1,fd=1))', $service->port, $service->service_key);
        }

        return [implode("\n", $lines), 0];
    }

    /**
     * @param  array<int, string>  $arguments
     * @return array{string, int}
     */
    private function processOutput(array $arguments): array
    {
        if ($arguments !== [] && ! in_array($arguments, [['aux'], ['-ef'], ['-e'], ['-f']], true)) {
            return ['ps: supported options: aux, -ef', 2];
        }

        $lines = ['USER         PID %CPU %MEM    VSZ   RSS TTY      STAT START   TIME COMMAND'];
        foreach (SimulationService::query()->orderBy('service_key')->limit(50)->get() as $index => $service) {
            $lines[] = sprintf('sim         %4d %4.1f %4.1f  125M   24M ?        Ssl  17:00   0:01 %s [SIMULATION]', 1000 + $index, $service->cpu_percent ?? 0, ($service->memory_mb ?? 0) / 1024, $service->service_key);
        }

        return [implode("\n", $lines), 0];
    }

    /**
     * @param  array<int, string>  $arguments
     * @return array{string, int}
     */
    private function systemctl(array $arguments): array
    {
        if ($arguments === [] || in_array($arguments, [['list-units'], ['--type=service'], ['list-units', '--type=service']], true)) {
            return [$this->systemctlOutput(), 0];
        }

        if (($arguments[0] ?? null) !== 'status' || count($arguments) !== 2) {
            return ['Usage: systemctl [list-units --type=service] | systemctl status <service>', 2];
        }

        $serviceName = preg_replace('/\.service$/i', '', $arguments[1]);
        $service = SimulationService::where('service_key', $serviceName)->first();
        if (! $service) {
            return ["Unit {$arguments[1]} could not be found.", 4];
        }

        $state = Str::lower($service->status);
        $output = sprintf("● %s.service - %s\n   Loaded: loaded (simulation registry)\n   Active: %s\n   Version: %s\n   Endpoint: %s", $service->service_key, $service->name, $state, $service->version ?? 'n/a', $service->endpoint ?? 'n/a');

        return [$output, $service->status === 'RUNNING' ? 0 : 3];
    }

    private function systemctlOutput(): string
    {
        $lines = ['UNIT                          LOAD   ACTIVE   SUB      DESCRIPTION'];
        foreach (SimulationService::query()->orderBy('service_key')->limit(100)->get() as $service) {
            $active = $service->status === 'RUNNING' ? 'active' : 'inactive';
            $sub = $service->status === 'RUNNING' ? 'running' : Str::lower($service->status);
            $lines[] = sprintf('%-29s loaded %-8s %-8s %s', $service->service_key.'.service', $active, $sub, $service->name);
        }

        return implode("\n", $lines);
    }

    /**
     * @param  array<int, string>  $arguments
     * @return array{string, int}
     */
    private function dockerInventory(array $arguments): array
    {
        if ($arguments === ['ps'] || $arguments === ['ps', '-a'] || $arguments === ['compose', 'ps']) {
            $services = SimulationService::query()->orderBy('service_key')->limit(50)->get();
            $lines = ['InfraLab service inventory (simulation registry; Docker host is not invoked)', 'NAME                 IMAGE                         STATUS      PORT'];

            foreach ($services as $service) {
                $lines[] = sprintf('infra-sim-%-12s %-29s %-11s %s', $service->service_key, 'infralab/'.$service->service_key.':'.($service->version ?? 'latest'), Str::lower($service->status), $service->port ?? '-');
            }

            return [implode("\n", $lines), 0];
        }

        if ($arguments === ['images']) {
            $lines = ['REPOSITORY          TAG         SOURCE'];
            foreach (SimulationService::query()->orderBy('service_key')->limit(50)->get() as $service) {
                $lines[] = sprintf('infralab/%-14s %-11s simulation registry', $service->service_key, $service->version ?? 'latest');
            }

            return [implode("\n", $lines), 0];
        }

        if ($arguments === ['stats', '--no-stream']) {
            $lines = ['NAME                 CPU %    MEM USAGE / LIMIT'];
            foreach (SimulationService::query()->orderBy('service_key')->limit(50)->get() as $service) {
                $lines[] = sprintf('infra-sim-%-12s %6.1f%%  %d MiB / simulated', $service->service_key, $service->cpu_percent ?? 0, $service->memory_mb ?? 0);
            }

            return [implode("\n", $lines), 0];
        }

        return ["docker: supported read-only commands are 'docker ps', 'docker ps -a', 'docker images', and 'docker stats --no-stream'. Output is based on the simulation service registry; the Docker host is not invoked.", 2];
    }

    /**
     * @param  array<int, string>  $arguments
     * @return array{string, int}
     */
    private function mysqlCommand(array $arguments): array
    {
        if ($arguments === ['--version'] || $arguments === ['-V']) {
            $connection = DB::connection();
            $version = $connection->getPdo()->getAttribute(\PDO::ATTR_SERVER_VERSION);

            return [sprintf('mysql  Ver 8.0 (InfraLab read-only client) for %s using %s', PHP_OS_FAMILY, $version), 0];
        }

        if (count($arguments) !== 2 || ! in_array($arguments[0], ['-e', '--execute'], true)) {
            return ['Usage: mysql --version | mysql -e "<read-only query>"', 2];
        }

        $statement = trim($arguments[1]);
        if (preg_match('/^show\s+tables$/i', $statement) === 1) {
            return ['Tables_in_'.DB::connection()->getDatabaseName()."\n".implode("\n", Schema::getTableListing(null, false)), 0];
        }

        if (preg_match('/^show\s+databases$/i', $statement) === 1) {
            return ["Database\n".DB::connection()->getDatabaseName(), 0];
        }

        if (preg_match('/^select\s+version\s*\(\s*\)$/i', $statement) === 1) {
            $version = DB::connection()->getPdo()->getAttribute(\PDO::ATTR_SERVER_VERSION);

            return ['VERSION()'."\n".$version, 0];
        }

        if (preg_match('/^(?:describe|desc)\s+([A-Za-z_][A-Za-z0-9_]*)$/i', $statement, $matches) === 1) {
            $table = $matches[1];
            if (! in_array($table, Schema::getTableListing(null, false), true)) {
                return ["Table not found: {$table}", 1];
            }

            return ['Field'."\n".implode("\n", Schema::getColumnListing($table)), 0];
        }

        if (preg_match('/^select\s+count\s*\(\s*\*\s*\)\s+from\s+`?([A-Za-z_][A-Za-z0-9_]*)`?$/i', $statement, $matches) === 1) {
            $table = $matches[1];
            if (! in_array($table, Schema::getTableListing(null, false), true)) {
                return ["Table not found: {$table}", 1];
            }

            return ['COUNT(*)'."\n".DB::table($table)->count(), 0];
        }

        return ['Query rejected by the read-only allowlist. Only SHOW TABLES, SHOW DATABASES, DESCRIBE <table>, SELECT VERSION(), and SELECT COUNT(*) FROM <table> are supported.', 126];
    }

    /**
     * @param  array<int, string>  $parts
     * @return array<int, string>
     */
    private function parseArguments(string $command): array
    {
        preg_match_all('/"([^"]*)"|\'([^\']*)\'|(\S+)/u', $command, $matches, PREG_SET_ORDER | PREG_UNMATCHED_AS_NULL);

        return array_map(
            fn (array $match): string => $match[1] ?? $match[2] ?? $match[3],
            $matches,
        );
    }

    private function helpText(string $type): string
    {
        $commonCommands = "Common read-only commands:\n  db:status                 Show the active database connection\n  db:tables                 List tables in the connected database\n  db:count <table>          Count rows in an existing table\n  history                   Show recent commands for this session";

        $targetCommands = match ($type) {
            'linux' => "Linux simulation:\n  pwd, cd <dir>, ls [-la] [path], cat <file>\n  grep [-i] <text> <file>, head/tail [-n count] <file>, wc <file>\n  hostname, uname [-a|-r|-m], uptime, date, whoami, id, echo <text>\n  free [-m|-g|-h], df [-h], top, ip [addr|link|route], ss -tuln\n  ps [aux|-ef], systemctl [list-units --type=service]\n  systemctl status <service>, docker ps, docker images, docker stats --no-stream\n  mysql --version, mysql -e \"SHOW TABLES\", mysql -e \"SELECT COUNT(*) FROM users\"",
            'proxmox' => "Proxmox simulation:\n  pveversion [-v], pvesm status\n  qm list, qm status <vmid>, qm config <vmid>\n  pct list, pct status <ctid>, pct config <ctid>",
            'mikrotik' => "MikroTik simulation:\n  /system identity print, /system resource print\n  /interface print [detail], /ip address print\n  /ip dhcp-server lease print, /ppp active print\n  /ip firewall filter print, /ip firewall nat print",
            'olt' => "OLT simulation:\n  show version, show pon status, show onu status [all]\n  show onu <index>, show alarm",
            'nas' => "NAS simulation:\n  storage status, df [-h], ls [-l|-la], du -sh",
            default => "Type 'help' to see commands for this environment.",
        };

        return $targetCommands."\n\n".$commonCommands."\n\nAll commands are read-only simulations. Shell chaining and arbitrary host commands are disabled.";
    }

    private function record(TerminalSession $session, string $command, string $output, int $exitCode): TerminalCommand
    {
        if (strlen($output) > self::OUTPUT_LIMIT_BYTES) {
            $output = mb_strcut($output, 0, self::OUTPUT_LIMIT_BYTES, 'UTF-8')."\n\n[Output truncated at 12 KB.]";
        }

        $record = $session->commands()->create([
            'command' => Str::limit($command, 255, ''),
            'output' => $output,
            'exit_code' => $exitCode,
        ]);

        $retainedIds = $session->commands()->latest('id')->limit(self::HISTORY_LIMIT)->pluck('id');
        $session->commands()->whereNotIn('id', $retainedIds)->delete();

        return $record;
    }
}
