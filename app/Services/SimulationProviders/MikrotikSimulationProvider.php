<?php

namespace App\Services\SimulationProviders;

use App\Contracts\Infrastructure\MikrotikProviderInterface;
use App\Models\MikrotikFirewallRule;
use App\Models\MikrotikInterface;
use App\Models\MikrotikIpAddress;
use App\Models\MikrotikRouter;
use App\Services\ActivityLogger;
use Illuminate\Support\Facades\Http;

class MikrotikSimulationProvider implements MikrotikProviderInterface
{
    private function notifyEngine(MikrotikRouter $router, string $command): void
    {
        try {
            Http::timeout(2)->post(config('infra.sim_engine_url', 'http://127.0.0.1:8092') . '/api/mikrotik/command', [
                'router_id' => $router->id,
                'command' => $command,
            ]);
        } catch (\Throwable) {
        }
    }

    public function toggleInterface(MikrotikInterface $interface, bool $enable): array
    {
        $interface->update([
            'enabled' => $enable,
            'running' => $enable,
            'rx_mbps' => $enable ? $interface->rx_mbps : 0,
            'tx_mbps' => $enable ? $interface->tx_mbps : 0,
        ]);
        $this->notifyEngine($interface->router, '/interface set ' . $interface->name . ' disabled=' . ($enable ? 'no' : 'yes'));
        ActivityLogger::log('mikrotik', 'interface.toggle', ($enable ? 'Enabled' : 'Disabled') . " interface {$interface->name} on {$interface->router->identity}", MikrotikRouter::class, $interface->router->id, ['target' => $interface->router->identity]);
        return ['ok' => true, 'enabled' => $enable];
    }

    public function createIpAddress(MikrotikRouter $router, array $data): array
    {
        $ip = MikrotikIpAddress::create([
            'mikrotik_router_id' => $router->id,
            'mikrotik_interface_id' => $data['mikrotik_interface_id'] ?? null,
            'address' => $data['address'],
            'network' => $data['network'] ?? explode('/', $data['address'])[0],
            'interface_name' => $data['interface_name'],
            'comment' => $data['comment'] ?? null,
        ]);
        $this->notifyEngine($router, "/ip address add address={$ip->address} interface={$ip->interface_name}");
        ActivityLogger::log('mikrotik', 'ip.create', "Added IP {$ip->address} on {$router->identity}", MikrotikRouter::class, $router->id, ['target' => $router->identity]);
        return ['ok' => true, 'id' => $ip->id];
    }

    public function createFirewallRule(MikrotikRouter $router, array $data): array
    {
        $rule = MikrotikFirewallRule::create([
            'mikrotik_router_id' => $router->id,
            'rule_type' => $data['rule_type'] ?? 'filter',
            'chain' => $data['chain'],
            'action' => $data['action'],
            'protocol' => $data['protocol'] ?? null,
            'src_address' => $data['src_address'] ?? null,
            'dst_address' => $data['dst_address'] ?? null,
            'dst_port' => $data['dst_port'] ?? null,
            'comment' => $data['comment'] ?? null,
        ]);
        $this->notifyEngine($router, "/ip firewall {$rule->rule_type} add chain={$rule->chain} action={$rule->action}");
        ActivityLogger::log('mikrotik', 'firewall.create', "Added {$rule->rule_type} rule ({$rule->chain}/{$rule->action}) on {$router->identity}", MikrotikRouter::class, $router->id, ['target' => $router->identity]);
        return ['ok' => true, 'id' => $rule->id];
    }

    public function restartRouter(MikrotikRouter $router): array
    {
        $logs = $router->logs ?? [];
        $logs[] = '[' . now()->format('H:i:s') . '] system,info router rebooted cleanly (simulation)';
        $router->update(['uptime_seconds' => 1, 'status' => 'online', 'logs' => array_slice($logs, -25)]);
        $this->notifyEngine($router, '/system reboot');
        ActivityLogger::log('mikrotik', 'router.reboot', "Rebooted simulated router {$router->identity}", MikrotikRouter::class, $router->id, ['target' => $router->identity]);
        return ['ok' => true];
    }

    public function exportConfig(MikrotikRouter $router): string
    {
        $lines = [
            "# RouterOS {$router->routeros_version} (SIMULATION EXPORT)",
            "/system identity set name=\"{$router->identity}\"",
        ];
        foreach ($router->ipAddresses as $ip) {
            $lines[] = "/ip address add address={$ip->address} interface={$ip->interface_name} comment=\"{$ip->comment}\"";
        }
        foreach ($router->firewallRules as $rule) {
            $lines[] = "/ip firewall {$rule->rule_type} add chain={$rule->chain} action={$rule->action} comment=\"{$rule->comment}\"";
        }
        return implode("\n", $lines) . "\n";
    }
}
