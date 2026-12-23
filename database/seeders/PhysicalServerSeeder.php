<?php

namespace Database\Seeders;

use App\Models\DataCenter;
use App\Models\PhysicalServer;
use App\Models\Rack;
use App\Models\RackDevice;
use Illuminate\Database\Seeder;

class PhysicalServerSeeder extends Seeder
{
    public function run(): void
    {
        $jkt = DataCenter::where('code', 'JKT-DC01')->first();
        $sub = DataCenter::where('code', 'SUB-DC02')->first();
        $rackA01 = Rack::where('code', 'JKT-A01')->first();
        $rackB01 = Rack::where('code', 'SUB-B01')->first();

        $servers = [
            [
                'datacenter_id' => $jkt->id, 'rack_id' => $rackA01->id,
                'hostname' => 'srv-dell-r750-01.sim.local', 'manufacturer' => 'Dell PowerEdge', 'model' => 'R750',
                'serial_number' => 'DL-SIM-750-001', 'management_ip' => '10.10.1.11', 'os_name' => 'Proxmox VE 8.3 (Debian 12)',
                'status' => 'online', 'health_status' => 'healthy', 'cpu_usage_percent' => 31.4, 'ram_total_gb' => 512, 'ram_used_gb' => 248,
                'temperature_c' => 41.5, 'fan_status' => 'optimal', 'psu_status' => 'redundant_ok', 'raid_status' => 'PERC H755 RAID10 Optimal',
                'uptime_seconds' => 1842300, 'agent_running' => true,
                'logs' => ['[OK] iDRAC9 telemetry agent initialized', '[INFO] Dual 1400W PSU redundant mode active'],
            ],
            [
                'datacenter_id' => $jkt->id, 'rack_id' => $rackA01->id,
                'hostname' => 'srv-hpe-dl380-02.sim.local', 'manufacturer' => 'HPE ProLiant', 'model' => 'DL380 Gen11',
                'serial_number' => 'HPE-SIM-380-002', 'management_ip' => '10.10.1.12', 'os_name' => 'Ubuntu 24.04.1 LTS',
                'status' => 'online', 'health_status' => 'healthy', 'cpu_usage_percent' => 22.8, 'ram_total_gb' => 256, 'ram_used_gb' => 112,
                'temperature_c' => 39.2, 'fan_status' => 'optimal', 'psu_status' => 'redundant_ok', 'raid_status' => 'SmartArray P408i RAID5 Optimal',
                'uptime_seconds' => 964200, 'agent_running' => true,
                'logs' => ['[OK] iLO 6 health agent running', '[INFO] NVMe array SMART check passed'],
            ],
            [
                'datacenter_id' => $sub->id, 'rack_id' => $rackB01->id,
                'hostname' => 'srv-lenovo-sr650-03.sim.local', 'manufacturer' => 'Lenovo ThinkSystem', 'model' => 'SR650 V3',
                'serial_number' => 'LNV-SIM-650-003', 'management_ip' => '10.20.1.13', 'os_name' => 'Rocky Linux 9.4',
                'status' => 'warning', 'health_status' => 'warning', 'cpu_usage_percent' => 76.2, 'ram_total_gb' => 128, 'ram_used_gb' => 104,
                'temperature_c' => 63.8, 'fan_status' => 'high_rpm', 'psu_status' => 'redundant_ok', 'raid_status' => 'ThinkSystem RAID 940-8i Optimal',
                'uptime_seconds' => 412800, 'agent_running' => true,
                'logs' => ['[WARN] CPU package temperature elevated (63.8C)', '[INFO] XClarity Controller fan profile boosted'],
            ],
        ];

        foreach ($servers as $idx => $s) {
            $server = PhysicalServer::updateOrCreate(['hostname' => $s['hostname']], $s);
            if ($server->cpus()->count() === 0) {
                $server->cpus()->create([
                    'socket_number' => 0,
                    'model' => $s['manufacturer'] === 'Dell PowerEdge' ? 'Intel Xeon Gold 6430' : 'AMD EPYC 9354',
                    'cores' => 32, 'threads' => 64, 'clock_ghz' => 2.80,
                    'temperature_c' => $s['temperature_c'], 'utilization_percent' => $s['cpu_usage_percent'],
                ]);
                $server->memoryModules()->createMany([
                    ['slot' => 'DIMM_A1', 'capacity_gb' => 64, 'type' => 'DDR5 ECC', 'speed_mhz' => 4800, 'status' => 'ok'],
                    ['slot' => 'DIMM_B1', 'capacity_gb' => 64, 'type' => 'DDR5 ECC', 'speed_mhz' => 4800, 'status' => 'ok'],
                ]);
                $server->disks()->createMany([
                    ['device_name' => '/dev/nvme0n1', 'model' => 'Samsung PM9A3 1.92TB', 'interface_type' => 'NVMe', 'capacity_gb' => 1920, 'used_percent' => 42.0, 'temperature_c' => 36.0, 'smart_status' => 'PASSED'],
                    ['device_name' => '/dev/nvme1n1', 'model' => 'Samsung PM9A3 1.92TB', 'interface_type' => 'NVMe', 'capacity_gb' => 1920, 'used_percent' => 41.5, 'temperature_c' => 35.5, 'smart_status' => 'PASSED'],
                ]);
                $server->networkInterfaces()->createMany([
                    ['name' => 'eno1', 'mac_address' => '00:1B:21:BB:10:0' . ($idx + 1), 'ip_address' => $s['management_ip'], 'speed_mbps' => 10000, 'link_status' => 'up', 'rx_bytes' => 982341200, 'tx_bytes' => 541239800],
                    ['name' => 'eno2', 'mac_address' => '00:1B:21:BB:10:1' . ($idx + 1), 'ip_address' => '172.16.10.' . (11 + $idx), 'speed_mbps' => 25000, 'link_status' => 'up', 'rx_bytes' => 1482341200, 'tx_bytes' => 841239800],
                ]);
            }

            RackDevice::updateOrCreate(
                ['rack_id' => $s['rack_id'], 'device_type' => 'physical_server', 'device_id' => $server->id],
                ['label' => $server->hostname, 'u_start' => 1 + ($idx * 4), 'u_height' => 2, 'status' => $server->status]
            );
        }
    }
}
