<?php

namespace App\Services\SimulationProviders;

use App\Contracts\Infrastructure\ProxmoxProviderInterface;
use App\Models\ProxmoxNode;
use App\Models\ProxmoxTask;
use App\Models\VirtualMachine;
use App\Models\VmSnapshot;
use App\Services\ActivityLogger;
use Illuminate\Support\Facades\Http;

class ProxmoxSimulationProvider implements ProxmoxProviderInterface
{
    public function createVm(ProxmoxNode $node, array $data): VirtualMachine
    {
        $nextVmid = (int) ($data['vmid'] ?? (VirtualMachine::max('vmid') ? VirtualMachine::max('vmid') + 1 : 100));
        $vm = VirtualMachine::create([
            'proxmox_node_id' => $node->id,
            'vmid' => $nextVmid,
            'name' => $data['name'],
            'status' => 'stopped',
            'cpu_cores' => $data['cpu_cores'] ?? 2,
            'cpu_usage_percent' => 0,
            'memory_mb' => $data['memory_mb'] ?? 4096,
            'memory_used_mb' => 0,
            'disk_gb' => $data['disk_gb'] ?? 40,
            'network_bridge' => $data['network_bridge'] ?? 'vmbr0',
            'ip_address' => $data['ip_address'] ?? null,
            'os_type' => $data['os_type'] ?? 'Ubuntu 24.04 LTS',
        ]);

        $this->recordTask($node, 'qmcreate', "VM {$vm->vmid} ({$vm->name})");
        ActivityLogger::log('proxmox', 'vm.create', "Created VM {$vm->vmid} ({$vm->name}) on {$node->name}", VirtualMachine::class, $vm->id, ['target' => $vm->name]);

        return $vm;
    }

    public function vmAction(VirtualMachine $vm, string $action): array
    {
        $url = config('infra.sim_engine_url', 'http://127.0.0.1:8092') . '/api/proxmox/vm/action';
        $response = ['ok' => true, 'simulation' => true];
        try {
            $resp = Http::timeout(2)->post($url, ['vmid' => $vm->vmid, 'action' => $action]);
            if ($resp->successful()) {
                $response = $resp->json();
            }
        } catch (\Throwable) {
        }

        if (in_array($action, ['stop', 'shutdown'], true)) {
            $vm->update(['status' => 'stopped', 'cpu_usage_percent' => 0, 'memory_used_mb' => 0, 'uptime_seconds' => 0]);
        } elseif (in_array($action, ['start', 'reboot', 'restart'], true)) {
            $vm->update([
                'status' => 'running',
                'cpu_usage_percent' => round(rand(8, 35) + (rand(0, 9) / 10), 1),
                'memory_used_mb' => (int) round($vm->memory_mb * 0.45),
                'uptime_seconds' => $action === 'start' ? max(1, $vm->uptime_seconds) : 1,
            ]);
        }

        $this->recordTask($vm->node, 'qm' . $action, "VM {$vm->vmid} ({$vm->name})");
        ActivityLogger::log('proxmox', "vm.{$action}", "Executed {$action} on VM {$vm->vmid} ({$vm->name})", VirtualMachine::class, $vm->id, ['target' => $vm->name]);

        return $response;
    }

    public function createSnapshot(VirtualMachine $vm, string $name, ?string $description = null, bool $includeRam = false): VmSnapshot
    {
        $snap = $vm->snapshots()->create([
            'name' => $name,
            'description' => $description,
            'include_ram' => $includeRam,
            'size_mb' => $includeRam ? 2048 : 512,
        ]);

        $this->recordTask($vm->node, 'qmsnapshot', "VM {$vm->vmid} snapshot {$name}");
        ActivityLogger::log('proxmox', 'vm.snapshot.create', "Created snapshot '{$name}' for VM {$vm->vmid}", VirtualMachine::class, $vm->id, ['target' => $vm->name]);

        return $snap;
    }

    public function deleteSnapshot(VmSnapshot $snapshot): void
    {
        $vm = $snapshot->virtualMachine;
        $name = $snapshot->name;
        $snapshot->delete();
        $this->recordTask($vm->node, 'qmdelsnapshot', "VM {$vm->vmid} snapshot {$name}");
        ActivityLogger::log('proxmox', 'vm.snapshot.delete', "Deleted snapshot '{$name}' from VM {$vm->vmid}", VirtualMachine::class, $vm->id, ['target' => $vm->name]);
    }

    private function recordTask(ProxmoxNode $node, string $type, string $target): void
    {
        ProxmoxTask::create([
            'proxmox_node_id' => $node->id,
            'upid' => sprintf('UPID:%s:%08X:%s:%s:root@pam:', $node->name, random_int(1000, 999999), dechex(time()), $type),
            'task_type' => $type,
            'target_name' => $target,
            'user' => 'root@pam',
            'status' => 'OK',
            'log_output' => "TASK OK: {$type} completed for {$target}\n",
            'started_at' => now(),
            'finished_at' => now(),
        ]);
    }
}
