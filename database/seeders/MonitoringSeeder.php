<?php

namespace Database\Seeders;

use App\Models\ApplicationSetting;
use App\Models\MonitoringEvent;
use App\Models\MonitoringMetric;
use App\Models\PhysicalServer;
use App\Models\SimulationService;
use Illuminate\Database\Seeder;

class MonitoringSeeder extends Seeder
{
    public function run(): void
    {
        $services = [
            ['service_key' => 'physical-server', 'name' => 'Physical Server Sim', 'category' => 'compute', 'status' => 'STOPPED', 'version' => '1.4.2-sim', 'endpoint' => 'http://127.0.0.1:8092/api/physical-server/health', 'port' => 8092],
            ['service_key' => 'proxmox', 'name' => 'Proxmox VE Sim API', 'category' => 'virtualization', 'status' => 'STOPPED', 'version' => '8.3.0-sim', 'endpoint' => 'http://127.0.0.1:8092/api/proxmox/health', 'port' => 8092],
            ['service_key' => 'mikrotik', 'name' => 'MikroTik RouterOS Sim', 'category' => 'network', 'status' => 'STOPPED', 'version' => '7.16.2-sim', 'endpoint' => 'http://127.0.0.1:8092/api/mikrotik/health', 'port' => 8092],
            ['service_key' => 'olt', 'name' => 'OLT/ONU Optical Sim', 'category' => 'optical', 'status' => 'STOPPED', 'version' => '2.1.0-sim', 'endpoint' => 'http://127.0.0.1:8092/api/olt/health', 'port' => 8092],
            ['service_key' => 'sftp', 'name' => 'SFTPGo Local Server', 'category' => 'storage', 'status' => 'STOPPED', 'version' => '2.6.x', 'endpoint' => 'http://127.0.0.1:8090/healthz', 'port' => 2022],
            ['service_key' => 'nas', 'name' => 'NAS Local Storage', 'category' => 'storage', 'status' => 'STOPPED', 'version' => '1.0.0-sim', 'endpoint' => 'http://127.0.0.1:8091/health', 'port' => 8091],
            ['service_key' => 'teleport', 'name' => 'Teleport Access Sim', 'category' => 'access', 'status' => 'STOPPED', 'version' => '16.4.0-sim', 'endpoint' => 'http://127.0.0.1:8092/api/teleport/health', 'port' => 8092],
        ];

        foreach ($services as $svc) {
            SimulationService::updateOrCreate(['service_key' => $svc['service_key']], $svc);
        }

        ApplicationSetting::updateOrCreate(['key' => 'simulation_mode'], ['value' => 'true', 'type' => 'boolean', 'group' => 'simulation', 'description' => 'Enforce local simulation-only mode']);
        ApplicationSetting::updateOrCreate(['key' => 'real_adapters_enabled'], ['value' => 'false', 'type' => 'boolean', 'group' => 'simulation', 'description' => 'Disable real production hardware adapters']);

        $srv = PhysicalServer::first();
        if ($srv && MonitoringMetric::count() === 0) {
            for ($i = 12; $i >= 0; $i--) {
                $ts = now()->subMinutes($i * 5);
                MonitoringMetric::create([
                    'source_type' => 'physical_server',
                    'source_id' => $srv->id,
                    'source_name' => $srv->hostname,
                    'metric_name' => 'cpu_percent',
                    'metric_value' => rand(22, 48),
                    'unit' => '%',
                    'recorded_at' => $ts,
                ]);
                MonitoringMetric::create([
                    'source_type' => 'physical_server',
                    'source_id' => $srv->id,
                    'source_name' => $srv->hostname,
                    'metric_name' => 'ram_percent',
                    'metric_value' => rand(44, 58),
                    'unit' => '%',
                    'recorded_at' => $ts,
                ]);
            }

            MonitoringEvent::create([
                'source_type' => 'system',
                'source_id' => 1,
                'source_name' => 'infra-platform',
                'event_type' => 'seed_initialized',
                'severity' => 'info',
                'message' => 'Initial simulation inventory and telemetry baseline seeded.',
                'occurred_at' => now(),
            ]);
        }
    }
}
