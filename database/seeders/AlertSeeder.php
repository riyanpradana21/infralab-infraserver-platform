<?php

namespace Database\Seeders;

use App\Models\MonitoringAlert;
use Illuminate\Database\Seeder;

class AlertSeeder extends Seeder
{
    public function run(): void
    {
        if (MonitoringAlert::count() > 0) {
            return;
        }

        MonitoringAlert::create([
            'source_type' => 'physical_server',
            'source_id' => 3,
            'source_name' => 'srv-lenovo-sr650-03.sim.local',
            'severity' => 'warning',
            'title' => 'Elevated CPU Temperature',
            'message' => 'CPU package temperature reached 63.8C (threshold: 60C).',
            'status' => 'active',
            'triggered_at' => now()->subMinutes(15),
        ]);

        MonitoringAlert::create([
            'source_type' => 'onu',
            'source_id' => 3,
            'source_name' => 'HWTC48570103',
            'severity' => 'critical',
            'title' => 'ONU Loss of Signal (LOS)',
            'message' => 'Optical RX signal dropped below -35 dBm on PON 0/1/0.',
            'status' => 'active',
            'triggered_at' => now()->subMinutes(18),
        ]);
    }
}
