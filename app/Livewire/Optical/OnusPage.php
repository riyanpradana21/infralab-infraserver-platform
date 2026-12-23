<?php

namespace App\Livewire\Optical;

use App\Contracts\Infrastructure\OltProviderInterface;
use App\Models\OltPonPort;
use App\Models\Onu;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('ONU / ONT Devices')]
class OnusPage extends Component
{
    use WithPagination;

    public string $search = '';
    public int $ponPortId = 1;
    public string $serialNumber = '';
    public string $customerName = '';
    public string $flashMessage = '';

    public function mount(): void
    {
        $this->ponPortId = OltPonPort::first()?->id ?? 1;
    }

    public function registerOnu(OltProviderInterface $provider): void
    {
        $this->validate([
            'ponPortId' => 'required|exists:olt_pon_ports,id',
            'serialNumber' => 'required|string|max:32|unique:onus,serial_number',
            'customerName' => 'required|string|max:120',
        ]);
        $port = OltPonPort::with('olt')->findOrFail($this->ponPortId);
        $onu = $provider->registerOnu($port->olt, $port, ['serial_number' => $this->serialNumber, 'customer_name' => $this->customerName]);
        $this->reset(['serialNumber', 'customerName']);
        $this->flashMessage = "Registered ONU {$onu->serial_number}.";
    }

    public function onuAction(int $id, string $action, OltProviderInterface $provider): void
    {
        $onu = Onu::findOrFail($id);
        $provider->onuAction($onu, $action);
        $this->flashMessage = "Executed '{$action}' on ONU {$onu->serial_number}.";
    }

    public function render()
    {
        return view('livewire.optical.onus-page', [
            'onus' => Onu::with(['olt', 'ponPort'])
                ->when($this->search, fn ($q) => $q->where('serial_number', 'like', "%{$this->search}%")->orWhere('customer_name', 'like', "%{$this->search}%"))
                ->paginate(10),
            'ponPorts' => OltPonPort::with('olt')->get(),
        ]);
    }
}
