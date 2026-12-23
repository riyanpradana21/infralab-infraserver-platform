<?php

namespace App\Livewire\Infrastructure;

use App\Contracts\Infrastructure\PhysicalServerProviderInterface;
use App\Models\PhysicalServer;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Physical Servers')]
class PhysicalServersPage extends Component
{
    use WithPagination;

    public string $search = '';
    public string $manufacturerFilter = '';
    public ?int $selectedId = null;
    public string $flashMessage = '';

    public function performAction(int $serverId, string $action, PhysicalServerProviderInterface $provider): void
    {
        $server = PhysicalServer::findOrFail($serverId);
        match ($action) {
            'start' => $provider->start($server),
            'shutdown' => $provider->shutdown($server),
            'reboot' => $provider->reboot($server),
            'restart_agent' => $provider->restartAgent($server),
        };
        $this->flashMessage = "Executed '{$action}' on {$server->hostname} (simulation).";
    }

    public function render()
    {
        $servers = PhysicalServer::with(['datacenter', 'rack', 'cpus', 'disks', 'networkInterfaces'])
            ->when($this->search, fn ($q) => $q->where('hostname', 'like', "%{$this->search}%")->orWhere('model', 'like', "%{$this->search}%"))
            ->when($this->manufacturerFilter, fn ($q) => $q->where('manufacturer', $this->manufacturerFilter))
            ->paginate(10);

        $selected = $this->selectedId ? PhysicalServer::with(['cpus', 'memoryModules', 'disks', 'networkInterfaces'])->find($this->selectedId) : null;

        return view('livewire.infrastructure.physical-servers-page', [
            'servers' => $servers,
            'selected' => $selected,
        ]);
    }
}
