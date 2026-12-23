<?php

namespace App\Livewire\Optical;

use App\Models\OltPonPort;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('PON Ports')]
class PonPortsPage extends Component
{
    public function render()
    {
        return view('livewire.optical.pon-ports-page', [
            'ports' => OltPonPort::with('olt')->withCount('onus')->get(),
        ]);
    }
}
