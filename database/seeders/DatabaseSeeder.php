<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolePermissionSeeder::class,
            UserSeeder::class,
            DataCenterSeeder::class,
            RackSeeder::class,
            PhysicalServerSeeder::class,
            ProxmoxSeeder::class,
            VirtualMachineSeeder::class,
            MikrotikSeeder::class,
            OLTSeeder::class,
            ONUSeeder::class,
            SFTPSeeder::class,
            NASSeeder::class,
            TeleportSeeder::class,
            MonitoringSeeder::class,
            TerminalSessionSeeder::class,
            AlertSeeder::class,
            ActivityLogSeeder::class,
        ]);
    }
}
