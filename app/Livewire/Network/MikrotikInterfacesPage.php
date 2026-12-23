<?php

namespace App\Livewire\Network;

use App\Contracts\Infrastructure\MikrotikProviderInterface;
use App\Models\MikrotikInterface;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('MikroTik Interfaces')]
class MikrotikInterfacesPage extends Component
{
    public function toggle(int $id, MikrotikProviderInterface $provider): void
    {
        $iface = MikrotikInterface::with('router')->findOrFail($id);
        $provider->toggleInterface($iface, ! $iface->enabled);
    }

    public function render()
    {
        return view('livewire.network.mikrotik-interfaces-page', [
            'interfaces' => MikrotikInterface::with('router')->get(),
        ]);
    }
}
