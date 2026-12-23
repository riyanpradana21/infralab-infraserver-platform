<?php

namespace App\Livewire\Virtualization;

use App\Models\LxcContainer;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('LXC Containers')]
class LxcContainersPage extends Component
{
    public function toggle(int $id): void
    {
        $ct = LxcContainer::findOrFail($id);
        $ct->update(['status' => $ct->status === 'running' ? 'stopped' : 'running']);
    }

    public function render()
    {
        return view('livewire.virtualization.lxc-containers-page', [
            'containers' => LxcContainer::with('node')->get(),
        ]);
    }
}
