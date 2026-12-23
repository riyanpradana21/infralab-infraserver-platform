<?php

namespace Database\Seeders;

use App\Models\PhysicalServer;
use App\Models\ProxmoxCluster;
use App\Models\ProxmoxNode;
use Illuminate\Database\Seeder;

class ProxmoxSeeder extends Seeder
{
    public function run(): void
    {
        $cluster = ProxmoxCluster::updateOrCreate(
            ['name' => 'pve-sim-cluster-01'],
            ['quorum_status' => 'quorate', 'version' => '8.3.2', 'status' => 'online', 'expected_votes' => 2]
        );

        $srv1 = PhysicalServer::where('hostname', 'srv-dell-r750-01.sim.local')->first();
        $srv2 = PhysicalServer::where('hostname', 'srv-hpe-dl380-02.sim.local')->first();

        $nodes = [
            [
                'proxmox_cluster_id' => $cluster->id,
                'physical_server_id' => $srv1?->id,
                'name' => 'pve-jkt-01',
                'ip_address' => '10.10.1.11',
                'pve_version' => 'pve-manager/8.3.2',
                'status' => 'online',
                'cpu_cores' => 64,
                'cpu_usage_percent' => 31.4,
                'memory_total_gb' => 512,
                'memory_used_gb' => 248,
                'uptime_seconds' => 1842300,
                'bridges' => ['vmbr0' => '10.10.10.0/24', 'vmbr1' => '172.16.20.0/24'],
            ],
            [
                'proxmox_cluster_id' => $cluster->id,
                'physical_server_id' => $srv2?->id,
                'name' => 'pve-jkt-02',
                'ip_address' => '10.10.1.12',
                'pve_version' => 'pve-manager/8.3.2',
                'status' => 'online',
                'cpu_cores' => 32,
                'cpu_usage_percent' => 22.8,
                'memory_total_gb' => 256,
                'memory_used_gb' => 112,
                'uptime_seconds' => 964200,
                'bridges' => ['vmbr0' => '10.10.10.0/24'],
            ],
        ];

        foreach ($nodes as $n) {
            $node = ProxmoxNode::updateOrCreate(['name' => $n['name']], $n);
            if ($node->storages()->count() === 0) {
                $node->storages()->createMany([
                    ['name' => 'local-lvm', 'type' => 'lvmthin', 'content_types' => 'images,rootdir', 'total_gb' => 3800, 'used_gb' => 1420, 'status' => 'active'],
                    ['name' => 'nas-shared-nfs', 'type' => 'nfs', 'content_types' => 'backup,iso,vztmpl', 'total_gb' => 8000, 'used_gb' => 2100, 'status' => 'active'],
                ]);
            }
        }
    }
}
