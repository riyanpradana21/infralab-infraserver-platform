<?php

namespace Database\Seeders;

use App\Models\LxcContainer;
use App\Models\ProxmoxNode;
use App\Models\ProxmoxTask;
use App\Models\VirtualMachine;
use Illuminate\Database\Seeder;

class VirtualMachineSeeder extends Seeder
{
    public function run(): void
    {
        $n1 = ProxmoxNode::where('name', 'pve-jkt-01')->first();
        $n2 = ProxmoxNode::where('name', 'pve-jkt-02')->first();

        $vms = [
            ['proxmox_node_id' => $n1->id, 'vmid' => 101, 'name' => 'app-prod-01', 'status' => 'running', 'cpu_cores' => 8, 'cpu_usage_percent' => 24.5, 'memory_mb' => 16384, 'memory_used_mb' => 9800, 'disk_gb' => 120, 'network_bridge' => 'vmbr0', 'ip_address' => '10.10.10.101', 'os_type' => 'Ubuntu 24.04 LTS', 'uptime_seconds' => 654300],
            ['proxmox_node_id' => $n1->id, 'vmid' => 102, 'name' => 'db-replica-01', 'status' => 'running', 'cpu_cores' => 16, 'cpu_usage_percent' => 41.2, 'memory_mb' => 32768, 'memory_used_mb' => 24500, 'disk_gb' => 500, 'network_bridge' => 'vmbr0', 'ip_address' => '10.10.10.102', 'os_type' => 'Debian 12', 'uptime_seconds' => 1245000],
            ['proxmox_node_id' => $n2->id, 'vmid' => 103, 'name' => 'radius-auth-01', 'status' => 'running', 'cpu_cores' => 4, 'cpu_usage_percent' => 8.4, 'memory_mb' => 8192, 'memory_used_mb' => 3100, 'disk_gb' => 60, 'network_bridge' => 'vmbr0', 'ip_address' => '10.10.10.103', 'os_type' => 'Ubuntu 24.04 LTS', 'uptime_seconds' => 432100],
            ['proxmox_node_id' => $n2->id, 'vmid' => 104, 'name' => 'staging-k8s-worker', 'status' => 'stopped', 'cpu_cores' => 8, 'cpu_usage_percent' => 0, 'memory_mb' => 16384, 'memory_used_mb' => 0, 'disk_gb' => 100, 'network_bridge' => 'vmbr0', 'ip_address' => '10.10.10.104', 'os_type' => 'Talos Linux', 'uptime_seconds' => 0],
        ];

        foreach ($vms as $v) {
            $vm = VirtualMachine::updateOrCreate(['vmid' => $v['vmid']], $v);
            if ($vm->vmid === 101 && $vm->snapshots()->count() === 0) {
                $vm->snapshots()->create(['name' => 'pre-upgrade-v2', 'description' => 'Clean snapshot before kernel update', 'include_ram' => false, 'size_mb' => 1024]);
            }
        }

        $lxcs = [
            ['proxmox_node_id' => $n1->id, 'ctid' => 201, 'hostname' => 'dns-unbound-01', 'template' => 'debian-12-standard', 'status' => 'running', 'cpu_cores' => 2, 'cpu_usage_percent' => 4.2, 'memory_mb' => 2048, 'memory_used_mb' => 520, 'disk_gb' => 16, 'network_bridge' => 'vmbr0', 'ip_address' => '10.10.10.201', 'uptime_seconds' => 1820000],
            ['proxmox_node_id' => $n2->id, 'ctid' => 202, 'hostname' => 'prometheus-collector', 'template' => 'ubuntu-24.04-standard', 'status' => 'running', 'cpu_cores' => 4, 'cpu_usage_percent' => 19.6, 'memory_mb' => 4096, 'memory_used_mb' => 2600, 'disk_gb' => 40, 'network_bridge' => 'vmbr0', 'ip_address' => '10.10.10.202', 'uptime_seconds' => 920000],
        ];

        foreach ($lxcs as $c) {
            LxcContainer::updateOrCreate(['ctid' => $c['ctid']], $c);
        }

        ProxmoxTask::updateOrCreate(
            ['upid' => 'UPID:pve-jkt-01:000010A4:00000001:qmstart:101:root@pam:'],
            ['proxmox_node_id' => $n1->id, 'task_type' => 'qmstart', 'target_name' => 'VM 101 (app-prod-01)', 'user' => 'root@pam', 'status' => 'OK', 'log_output' => "TASK OK: VM 101 started cleanly.\n", 'started_at' => now()->subHours(6), 'finished_at' => now()->subHours(6)->addSeconds(4)]
        );
    }
}
