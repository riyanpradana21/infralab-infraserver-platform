<?php

namespace Database\Seeders;

use App\Models\Olt;
use App\Models\OltAlarm;
use App\Models\Onu;
use Illuminate\Database\Seeder;

class ONUSeeder extends Seeder
{
    public function run(): void
    {
        $huawei = Olt::where('name', 'olt-huawei-jkt-01')->first();
        $zte = Olt::where('name', 'olt-zte-sub-01')->first();
        $hwPort0 = $huawei?->ponPorts()->first();
        $ztePort0 = $zte?->ponPorts()->first();

        $onus = [
            ['olt_id' => $huawei->id, 'olt_pon_port_id' => $hwPort0->id, 'onu_index' => 1, 'serial_number' => 'HWTC48570101', 'customer_name' => 'PT Nusantara Cloud', 'model' => 'HG8245H5', 'status' => 'online', 'rx_power_dbm' => -17.80, 'tx_power_dbm' => 2.15, 'signal_quality' => 'good', 'distance_m' => 640, 'uptime_seconds' => 604800],
            ['olt_id' => $huawei->id, 'olt_pon_port_id' => $hwPort0->id, 'onu_index' => 2, 'serial_number' => 'HWTC48570102', 'customer_name' => 'Budi Santoso', 'model' => 'EG8141A5', 'status' => 'online', 'rx_power_dbm' => -20.40, 'tx_power_dbm' => 1.90, 'signal_quality' => 'good', 'distance_m' => 1420, 'uptime_seconds' => 312000],
            ['olt_id' => $huawei->id, 'olt_pon_port_id' => $hwPort0->id, 'onu_index' => 3, 'serial_number' => 'HWTC48570103', 'customer_name' => 'Klinik Sehat', 'model' => 'HG8245H5', 'status' => 'los', 'rx_power_dbm' => -40.00, 'tx_power_dbm' => 0.00, 'signal_quality' => 'los', 'distance_m' => 2100, 'uptime_seconds' => 0],
            ['olt_id' => $zte->id, 'olt_pon_port_id' => $ztePort0->id, 'onu_index' => 1, 'serial_number' => 'ZTEGC9012201', 'customer_name' => 'CV Maju Jaya', 'model' => 'F670L', 'status' => 'online', 'rx_power_dbm' => -19.10, 'tx_power_dbm' => 2.30, 'signal_quality' => 'good', 'distance_m' => 980, 'uptime_seconds' => 518400],
        ];

        foreach ($onus as $u) {
            $onu = Onu::updateOrCreate(['serial_number' => $u['serial_number']], $u);
            if ($onu->status === 'los' && OltAlarm::where('onu_id', $onu->id)->where('is_resolved', false)->count() === 0) {
                OltAlarm::create([
                    'olt_id' => $onu->olt_id,
                    'onu_id' => $onu->id,
                    'alarm_code' => 'ONU_LOS',
                    'severity' => 'critical',
                    'message' => "Loss of Signal detected on ONU {$onu->serial_number} ({$onu->customer_name})",
                    'is_resolved' => false,
                    'occurred_at' => now()->subMinutes(18),
                ]);
            }
        }
    }
}
