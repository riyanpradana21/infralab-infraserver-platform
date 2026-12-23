<?php

namespace App\Livewire\Network;

use App\Models\MikrotikDhcpLease;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('MikroTik DHCP Leases')]
class MikrotikDhcpPage extends Component
{
    public function render()
    {
        return view('livewire.network.mikrotik-dhcp-page', [
            'leases' => MikrotikDhcpLease::with('router')->get(),
        ]);
    }
}
