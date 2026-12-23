<?php

namespace Database\Seeders;

use App\Models\NasDevice;
use Illuminate\Database\Seeder;

class NASSeeder extends Seeder
{
    public function run(): void
    {
        $nas = NasDevice::updateOrCreate(
            ['name' => 'nas-core-01'],
            ['model' => 'Synology RS2423+ Sim', 'ip_address' => '127.0.0.1', 'api_url' => 'http://127.0.0.1:8091', 'status' => 'online', 'health_status' => 'healthy', 'temperature_c' => 35.5, 'uptime_seconds' => 2100000]
        );

        if ($nas->storagePools()->count() === 0) {
            $pool = $nas->storagePools()->create(['name' => 'pool-nvme-01', 'raid_type' => 'RAID5', 'total_gb' => 16000, 'used_gb' => 3200, 'status' => 'healthy']);
            $vol = $pool->volumes()->create(['name' => 'vol-shared-01', 'filesystem' => 'btrfs', 'capacity_gb' => 12000, 'used_gb' => 3200, 'status' => 'online']);
            $vol->sharedFolders()->createMany([
                ['name' => 'iso-images', 'relative_path' => 'iso-images', 'quota_gb' => 1000, 'access_mode' => 'read_write'],
                ['name' => 'vm-backups', 'relative_path' => 'vm-backups', 'quota_gb' => 4000, 'access_mode' => 'read_write'],
                ['name' => 'network-configs', 'relative_path' => 'network-configs', 'quota_gb' => 500, 'access_mode' => 'read_write'],
            ]);
            $nas->users()->createMany([
                ['username' => 'nas_admin', 'role' => 'admin', 'quota_gb' => 2000, 'is_active' => true, 'folder_permissions' => ['iso-images' => 'rw', 'vm-backups' => 'rw']],
                ['username' => 'proxmox_nfs', 'role' => 'service', 'quota_gb' => 4000, 'is_active' => true, 'folder_permissions' => ['vm-backups' => 'rw']],
            ]);
        }
    }
}
