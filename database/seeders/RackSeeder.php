<?php

namespace Database\Seeders;

use App\Models\DataCenter;
use App\Models\Rack;
use Illuminate\Database\Seeder;

class RackSeeder extends Seeder
{
    public function run(): void
    {
        $jkt = DataCenter::where('code', 'JKT-DC01')->first();
        $sub = DataCenter::where('code', 'SUB-DC02')->first();

        $racks = [
            ['datacenter_id' => $jkt->id, 'name' => 'Rack A01 - Compute', 'code' => 'JKT-A01', 'total_units' => 42, 'used_units' => 24, 'power_limit_kw' => 15.0, 'power_draw_kw' => 6.8, 'status' => 'active'],
            ['datacenter_id' => $jkt->id, 'name' => 'Rack A02 - Storage & Network', 'code' => 'JKT-A02', 'total_units' => 42, 'used_units' => 18, 'power_limit_kw' => 12.0, 'power_draw_kw' => 4.9, 'status' => 'active'],
            ['datacenter_id' => $sub->id, 'name' => 'Rack B01 - Optical & Edge', 'code' => 'SUB-B01', 'total_units' => 42, 'used_units' => 14, 'power_limit_kw' => 10.0, 'power_draw_kw' => 3.5, 'status' => 'active'],
        ];

        foreach ($racks as $r) {
            Rack::updateOrCreate(['code' => $r['code']], $r);
        }
    }
}
