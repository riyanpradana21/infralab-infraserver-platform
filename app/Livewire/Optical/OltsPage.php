<?php

namespace App\Livewire\Optical;

use App\Models\Olt;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('OLT Inventory')]
class OltsPage extends Component
{
    public function render()
    {
        return view('livewire.optical.olts-page', [
            'olts' => Olt::withCount(['slots', 'ponPorts', 'onus'])->get(),
        ]);
    }
}
