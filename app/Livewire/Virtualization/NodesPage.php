<?php

namespace App\Livewire\Virtualization;

use App\Models\ProxmoxNode;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Proxmox Nodes')]
class NodesPage extends Component
{
    public function render()
    {
        return view('livewire.virtualization.nodes-page', [
            'nodes' => ProxmoxNode::with(['cluster', 'storages'])->withCount(['virtualMachines', 'lxcContainers'])->get(),
        ]);
    }
}
