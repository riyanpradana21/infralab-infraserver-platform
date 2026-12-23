<?php

namespace App\Livewire\Storage;

use App\Models\NasStoragePool;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('NAS Storage Pools')]
class NasStoragePoolsPage extends Component
{
    public function render()
    {
        return view('livewire.storage.nas-storage-pools-page', [
            'pools' => NasStoragePool::with(['nasDevice', 'volumes'])->get(),
        ]);
    }
}
