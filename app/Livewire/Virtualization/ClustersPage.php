<?php

namespace App\Livewire\Virtualization;

use App\Models\ProxmoxCluster;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Proxmox Clusters')]
class ClustersPage extends Component
{
    public function render()
    {
        return view('livewire.virtualization.clusters-page', [
            'clusters' => ProxmoxCluster::with('nodes')->get(),
        ]);
    }
}
