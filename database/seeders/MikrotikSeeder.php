<?php

namespace Database\Seeders;

use App\Models\MikrotikRouter;
use Illuminate\Database\Seeder;

class MikrotikSeeder extends Seeder
{
    public function run(): void
    {
        $routers = [
            [
                'identity' => 'core-gw-jkt-01',
                'model' => 'CCR2116-12G-4S+',
                'routeros_version' => '7.16.2',
                'management_ip' => '10.10.0.1',
                'status' => 'online',
                'cpu_usage_percent' => 16.4,
                'ram_total_mb' => 16384,
                'ram_used_mb' => 2840,
                'uptime_seconds' => 2419200,
                'routing_table' => [
                    ['dst' => '0.0.0.0/0', 'gateway' => '103.10.0.1', 'distance' => 1, 'status' => 'reachable'],
                    ['dst' => '10.10.0.0/16', 'gateway' => 'bridge-lan', 'distance' => 0, 'status' => 'connected'],
                    ['dst' => '172.16.0.0/16', 'gateway' => 'sfp-sfpplus1', 'distance' => 1, 'status' => 'reachable'],
                ],
                'logs' => ['system,info router booted cleanly', 'pppoe,info pppoe-isp: 42 active sessions'],
            ],
            [
                'identity' => 'bng-pppoe-sub-02',
                'model' => 'CCR2004-1G-12S+2XS',
                'routeros_version' => '7.16.2',
                'management_ip' => '10.20.0.1',
                'status' => 'online',
                'cpu_usage_percent' => 22.1,
                'ram_total_mb' => 4096,
                'ram_used_mb' => 1180,
                'uptime_seconds' => 1123200,
                'routing_table' => [
                    ['dst' => '0.0.0.0/0', 'gateway' => '10.10.0.1', 'distance' => 1, 'status' => 'reachable'],
                    ['dst' => '10.20.0.0/16', 'gateway' => 'bridge-olt', 'distance' => 0, 'status' => 'connected'],
                ],
                'logs' => ['system,info BNG subscriber profile loaded'],
            ],
        ];

        foreach ($routers as $idx => $r) {
            $router = MikrotikRouter::updateOrCreate(['identity' => $r['identity']], $r);
            if ($router->interfaces()->count() === 0) {
                $eth1 = $router->interfaces()->create(['name' => 'ether1-wan', 'type' => 'ether', 'mac_address' => 'D4:01:C3:10:0' . ($idx + 1) . ':01', 'enabled' => true, 'running' => true, 'mtu' => 1500, 'rx_mbps' => 842.5, 'tx_mbps' => 312.4]);
                $sfp1 = $router->interfaces()->create(['name' => 'sfp-sfpplus1-olt', 'type' => 'sfp-sfpplus', 'mac_address' => 'D4:01:C3:10:0' . ($idx + 1) . ':02', 'enabled' => true, 'running' => true, 'mtu' => 1500, 'rx_mbps' => 610.2, 'tx_mbps' => 1240.8]);
                $router->ipAddresses()->createMany([
                    ['mikrotik_interface_id' => $eth1->id, 'address' => '103.10.' . ($idx + 1) . '.2/30', 'network' => '103.10.' . ($idx + 1) . '.0', 'interface_name' => 'ether1-wan', 'comment' => 'Upstream Transit'],
                    ['mikrotik_interface_id' => $sfp1->id, 'address' => $r['management_ip'] . '/24', 'network' => substr($r['management_ip'], 0, -1) . '0', 'interface_name' => 'sfp-sfpplus1-olt', 'comment' => 'OLT Uplink'],
                ]);
                $router->firewallRules()->createMany([
                    ['rule_type' => 'filter', 'chain' => 'input', 'action' => 'accept', 'protocol' => 'tcp', 'dst_port' => '8291,22', 'src_address' => '10.0.0.0/8', 'packets' => 14200, 'comment' => 'Allow Management'],
                    ['rule_type' => 'nat', 'chain' => 'srcnat', 'action' => 'masquerade', 'src_address' => '10.0.0.0/8', 'packets' => 892410, 'comment' => 'Default ISP NAT'],
                ]);
                $router->dhcpLeases()->createMany([
                    ['server_name' => 'dhcp-mgmt', 'ip_address' => '10.10.0.50', 'mac_address' => '00:1B:21:AA:11:01', 'host_name' => 'olt-huawei-01', 'status' => 'bound'],
                    ['server_name' => 'dhcp-mgmt', 'ip_address' => '10.10.0.51', 'mac_address' => '00:1B:21:AA:11:02', 'host_name' => 'nas-synology-01', 'status' => 'bound'],
                ]);
                $router->pppoeSessions()->createMany([
                    ['username' => 'cust-jkt-1001@sim.isp', 'caller_id' => '48:57:02:11:22:01', 'ip_address' => '100.64.1.10', 'profile' => '100M-Fiber', 'status' => 'active', 'uptime_seconds' => 86400, 'rx_mbps' => 12.4, 'tx_mbps' => 45.8],
                    ['username' => 'cust-jkt-1002@sim.isp', 'caller_id' => '48:57:02:11:22:02', 'ip_address' => '100.64.1.11', 'profile' => '300M-Fiber', 'status' => 'active', 'uptime_seconds' => 43200, 'rx_mbps' => 28.1, 'tx_mbps' => 112.5],
                ]);
            }
        }
    }
}
