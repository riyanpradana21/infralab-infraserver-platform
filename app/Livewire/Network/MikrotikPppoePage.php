<?php

namespace App\Livewire\Network;

use App\Models\MikrotikPppoeSession;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('MikroTik PPPoE Sessions')]
class MikrotikPppoePage extends Component
{
    public function render()
    {
        return view('livewire.network.mikrotik-pppoe-page', [
            'sessions' => MikrotikPppoeSession::with('router')->get(),
        ]);
    }
}
