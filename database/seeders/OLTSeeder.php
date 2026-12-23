<?php

namespace Database\Seeders;

use App\Models\Olt;
use Illuminate\Database\Seeder;

class OLTSeeder extends Seeder
{
    public function run(): void
    {
        $olts = [
            ['name' => 'olt-huawei-jkt-01', 'vendor' => 'Huawei', 'model' => 'MA5800-X7', 'management_ip' => '10.10.0.50', 'firmware_version' => 'V100R022C10', 'status' => 'online', 'temperature_c' => 38.5, 'uptime_seconds' => 3283200],
            ['name' => 'olt-zte-sub-01', 'vendor' => 'ZTE', 'model' => 'C600', 'management_ip' => '10.20.0.50', 'firmware_version' => 'V1.2.1P3', 'status' => 'online', 'temperature_c' => 40.2, 'uptime_seconds' => 1900800],
            ['name' => 'olt-fiberhome-01', 'vendor' => 'FiberHome', 'model' => 'AN6000-17', 'management_ip' => '10.10.0.52', 'firmware_version' => 'RP1000', 'status' => 'online', 'temperature_c' => 37.8, 'uptime_seconds' => 1420000],
            ['name' => 'olt-vsol-edge-01', 'vendor' => 'VSOL', 'model' => 'V1600G2-B', 'management_ip' => '10.20.0.52', 'firmware_version' => 'V2.0.9R', 'status' => 'online', 'temperature_c' => 36.1, 'uptime_seconds' => 864000],
        ];

        foreach ($olts as $o) {
            $olt = Olt::updateOrCreate(['name' => $o['name']], $o);
            if ($olt->slots()->count() === 0) {
                $slot = $olt->slots()->create(['slot_number' => 1, 'board_type' => 'GPFD-16', 'status' => 'normal', 'temperature_c' => $o['temperature_c']]);
                for ($p = 0; $p < 4; $p++) {
                    $olt->ponPorts()->create([
                        'olt_slot_id' => $slot->id,
                        'port_name' => "0/1/{$p}",
                        'technology' => 'GPON',
                        'status' => 'up',
                        'tx_power_dbm' => 3.40,
                        'utilization_percent' => 22.0 + ($p * 8),
                        'max_onus' => 128,
                    ]);
                }
            }
        }
    }
}
