<?php

namespace App\Livewire\Network;

use App\Contracts\Infrastructure\MikrotikProviderInterface;
use App\Models\MikrotikRouter;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('MikroTik Routers')]
class MikrotikRoutersPage extends Component
{
    public ?int $selectedRouterId = null;
    public string $newIpAddress = '';
    public string $newIpInterface = 'ether1-wan';
    public string $fwChain = 'input';
    public string $fwAction = 'accept';
    public string $fwPort = '';
    public string $exportedConfig = '';
    public string $flashMessage = '';

    public function mount(): void
    {
        $this->selectedRouterId = MikrotikRouter::first()?->id;
    }

    public function addIp(MikrotikProviderInterface $provider): void
    {
        $this->validate(['selectedRouterId' => 'required|exists:mikrotik_routers,id', 'newIpAddress' => 'required|string|max:45']);
        $router = MikrotikRouter::findOrFail($this->selectedRouterId);
        $provider->createIpAddress($router, ['address' => $this->newIpAddress, 'interface_name' => $this->newIpInterface]);
        $this->newIpAddress = '';
        $this->flashMessage = 'IP address added to simulated router.';
    }

    public function addFirewallRule(MikrotikProviderInterface $provider): void
    {
        $this->validate(['selectedRouterId' => 'required|exists:mikrotik_routers,id', 'fwChain' => 'required', 'fwAction' => 'required']);
        $router = MikrotikRouter::findOrFail($this->selectedRouterId);
        $provider->createFirewallRule($router, ['chain' => $this->fwChain, 'action' => $this->fwAction, 'protocol' => 'tcp', 'dst_port' => $this->fwPort ?: null]);
        $this->fwPort = '';
        $this->flashMessage = 'Firewall rule added.';
    }

    public function reboot(int $id, MikrotikProviderInterface $provider): void
    {
        $provider->restartRouter(MikrotikRouter::findOrFail($id));
        $this->flashMessage = 'Simulated router rebooted.';
    }

    public function export(int $id, MikrotikProviderInterface $provider): void
    {
        $this->exportedConfig = $provider->exportConfig(MikrotikRouter::with(['ipAddresses', 'firewallRules'])->findOrFail($id));
    }

    public function render()
    {
        return view('livewire.network.mikrotik-routers-page', [
            'routers' => MikrotikRouter::with(['ipAddresses', 'firewallRules'])->get(),
            'selected' => $this->selectedRouterId ? MikrotikRouter::with(['ipAddresses', 'firewallRules'])->find($this->selectedRouterId) : null,
        ]);
    }
}
