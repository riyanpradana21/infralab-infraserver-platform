<?php

namespace App\Services;

use App\Models\MikrotikMetric;
use App\Models\MikrotikRouter;
use App\Models\MonitoringAlert;
use App\Models\MonitoringMetric;
use App\Models\Onu;
use App\Models\OnuMetric;
use App\Models\PhysicalServer;
use App\Models\ServerHealthMetric;

class MetricsGeneratorService
{
    public function tick(): void
    {
        $now = now();

        foreach (PhysicalServer::where('status', '!=', 'offline')->get() as $srv) {
            $cpu = max(5, min(95, round($srv->cpu_usage_percent + rand(-5, 6), 1)));
            $ramPct = $srv->ram_total_gb > 0 ? round(($srv->ram_used_gb / $srv->ram_total_gb) * 100, 1) : 40;
            $temp = max(32, min(80, round($srv->temperature_c + rand(-2, 2), 1)));
            $rx = round(rand(120, 950) + (rand(0, 9) / 10), 1);
            $tx = round(rand(80, 620) + (rand(0, 9) / 10), 1);

            $srv->update([
                'cpu_usage_percent' => $cpu,
                'temperature_c' => $temp,
                'uptime_seconds' => $srv->uptime_seconds + 60,
                'health_status' => $temp >= 70 || $cpu >= 90 ? 'warning' : 'healthy',
            ]);

            ServerHealthMetric::create([
                'physical_server_id' => $srv->id,
                'cpu_percent' => $cpu,
                'memory_percent' => $ramPct,
                'temperature_c' => $temp,
                'power_watts' => 240 + ($cpu * 2.2),
                'network_rx_mbps' => $rx,
                'network_tx_mbps' => $tx,
                'recorded_at' => $now,
            ]);

            MonitoringMetric::create([
                'source_type' => 'physical_server',
                'source_id' => $srv->id,
                'source_name' => $srv->hostname,
                'metric_name' => 'cpu_percent',
                'metric_value' => $cpu,
                'unit' => '%',
                'recorded_at' => $now,
            ]);

            if ($cpu >= 88) {
                MonitoringAlert::firstOrCreate(
                    ['source_type' => 'physical_server', 'source_id' => $srv->id, 'title' => 'High CPU Utilization', 'status' => 'active'],
                    [
                        'source_name' => $srv->hostname,
                        'severity' => 'warning',
                        'message' => "CPU utilization reached {$cpu}% on {$srv->hostname}",
                        'triggered_at' => $now,
                    ]
                );
            }
        }

        foreach (MikrotikRouter::where('status', 'online')->get() as $router) {
            $cpu = max(3, min(85, round($router->cpu_usage_percent + rand(-3, 4), 1)));
            $rx = round(rand(400, 1800) + (rand(0, 9) / 10), 1);
            $tx = round(rand(200, 1200) + (rand(0, 9) / 10), 1);
            $router->update(['cpu_usage_percent' => $cpu, 'uptime_seconds' => $router->uptime_seconds + 60]);

            MikrotikMetric::create([
                'mikrotik_router_id' => $router->id,
                'cpu_percent' => $cpu,
                'memory_percent' => $router->ram_total_mb > 0 ? round(($router->ram_used_mb / $router->ram_total_mb) * 100, 1) : 20,
                'rx_mbps' => $rx,
                'tx_mbps' => $tx,
                'active_pppoe' => $router->pppoeSessions()->where('status', 'active')->count(),
                'recorded_at' => $now,
            ]);
        }

        foreach (Onu::where('status', 'online')->get() as $onu) {
            $rx = max(-27.0, min(-14.0, round($onu->rx_power_dbm + (rand(-3, 3) / 10), 2)));
            $onu->update(['rx_power_dbm' => $rx, 'uptime_seconds' => $onu->uptime_seconds + 60]);
            OnuMetric::create([
                'onu_id' => $onu->id,
                'rx_power_dbm' => $rx,
                'tx_power_dbm' => $onu->tx_power_dbm,
                'temperature_c' => 41.0 + (rand(0, 30) / 10),
                'recorded_at' => $now,
            ]);
        }
    }
}
