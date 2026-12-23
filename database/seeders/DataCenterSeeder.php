<?php

namespace Database\Seeders;

use App\Models\DataCenter;
use Illuminate\Database\Seeder;

class DataCenterSeeder extends Seeder
{
    public function run(): void
    {
        $dcs = [
            ['name' => 'Jakarta Core DC-01', 'code' => 'JKT-DC01', 'location' => 'Jakarta, ID', 'tier' => 'Tier III', 'status' => 'online', 'power_capacity_kw' => 240, 'power_usage_kw' => 118.4, 'temperature_c' => 20.8, 'humidity_percent' => 44.5, 'notes' => 'Primary simulated core datacenter'],
            ['name' => 'Surabaya Edge DC-02', 'code' => 'SUB-DC02', 'location' => 'Surabaya, ID', 'tier' => 'Tier II', 'status' => 'online', 'power_capacity_kw' => 120, 'power_usage_kw' => 54.2, 'temperature_c' => 22.1, 'humidity_percent' => 47.0, 'notes' => 'Regional edge POP and optical aggregation'],
        ];

        foreach ($dcs as $dc) {
            DataCenter::updateOrCreate(['code' => $dc['code']], $dc);
        }
    }
}
