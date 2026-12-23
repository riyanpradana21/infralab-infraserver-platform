<?php

namespace App\Livewire\Storage;

use App\Models\NasSharedFolder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('NAS Shared Folders')]
class NasSharedFoldersPage extends Component
{
    public function render()
    {
        return view('livewire.storage.nas-shared-folders-page', [
            'folders' => NasSharedFolder::with('volume.pool.nasDevice')->get(),
        ]);
    }
}
