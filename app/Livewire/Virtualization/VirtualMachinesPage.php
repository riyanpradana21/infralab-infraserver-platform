<?php

namespace App\Livewire\Virtualization;

use App\Contracts\Infrastructure\ProxmoxProviderInterface;
use App\Models\ProxmoxNode;
use App\Models\ProxmoxTask;
use App\Models\VirtualMachine;
use App\Models\VmSnapshot;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Proxmox Virtual Machines')]
class VirtualMachinesPage extends Component
{
    use WithPagination;

    public string $search = '';
    public bool $showCreateModal = false;
    public int $nodeId = 1;
    public string $name = '';
    public int $cpu_cores = 4;
    public int $memory_mb = 4096;
    public int $disk_gb = 40;
    public string $snapshotName = '';
    public ?int $snapshotVmId = null;
    public string $flashMessage = '';

    public function mount(): void
    {
        $this->nodeId = ProxmoxNode::first()?->id ?? 1;
    }

    public function createVm(ProxmoxProviderInterface $provider): void
    {
        $this->validate([
            'nodeId' => 'required|exists:proxmox_nodes,id',
            'name' => 'required|string|max:64',
            'cpu_cores' => 'required|integer|min:1|max:64',
            'memory_mb' => 'required|integer|min:512|max:131072',
            'disk_gb' => 'required|integer|min:10|max:4000',
        ]);
        $node = ProxmoxNode::findOrFail($this->nodeId);
        $vm = $provider->createVm($node, [
            'name' => $this->name,
            'cpu_cores' => $this->cpu_cores,
            'memory_mb' => $this->memory_mb,
            'disk_gb' => $this->disk_gb,
        ]);
        $this->showCreateModal = false;
        $this->reset(['name']);
        $this->flashMessage = "Created VM {$vm->vmid} ({$vm->name}).";
    }

    public function vmAction(int $vmId, string $action, ProxmoxProviderInterface $provider): void
    {
        $vm = VirtualMachine::findOrFail($vmId);
        $provider->vmAction($vm, $action);
        $this->flashMessage = "VM {$vm->vmid} action '{$action}' executed.";
    }

    public function deleteVm(int $vmId): void
    {
        $vm = VirtualMachine::findOrFail($vmId);
        $vm->delete();
        $this->flashMessage = "VM {$vm->vmid} deleted.";
    }

    public function createSnapshot(ProxmoxProviderInterface $provider): void
    {
        $this->validate(['snapshotVmId' => 'required|exists:virtual_machines,id', 'snapshotName' => 'required|string|max:64']);
        $vm = VirtualMachine::findOrFail($this->snapshotVmId);
        $provider->createSnapshot($vm, $this->snapshotName, 'Manual simulation snapshot');
        $this->reset(['snapshotName', 'snapshotVmId']);
        $this->flashMessage = "Snapshot created for VM {$vm->vmid}.";
    }

    public function deleteSnapshot(int $id, ProxmoxProviderInterface $provider): void
    {
        $provider->deleteSnapshot(VmSnapshot::findOrFail($id));
        $this->flashMessage = "Snapshot deleted.";
    }

    public function render()
    {
        return view('livewire.virtualization.virtual-machines-page', [
            'vms' => VirtualMachine::with(['node', 'snapshots'])
                ->when($this->search, fn ($q) => $q->where('name', 'like', "%{$this->search}%"))
                ->paginate(10),
            'nodes' => ProxmoxNode::all(),
            'tasks' => ProxmoxTask::with('node')->latest()->take(8)->get(),
        ]);
    }
}
