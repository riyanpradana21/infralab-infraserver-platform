<?php

namespace App\Livewire\Infrastructure;

use App\Models\DataCenter;
use App\Services\ActivityLogger;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Data Centers')]
class DataCentersPage extends Component
{
    use WithPagination;

    public string $search = '';
    public bool $showModal = false;
    public ?int $editingId = null;
    public string $name = '';
    public string $code = '';
    public string $location = '';
    public string $tier = 'Tier III';

    public function openCreate(): void
    {
        $this->reset(['editingId', 'name', 'code', 'location']);
        $this->tier = 'Tier III';
        $this->showModal = true;
    }

    public function save(): void
    {
        $data = $this->validate([
            'name' => 'required|string|max:120',
            'code' => 'required|string|max:32',
            'location' => 'required|string|max:120',
            'tier' => 'required|string|max:32',
        ]);
        DataCenter::updateOrCreate(['id' => $this->editingId], $data);
        ActivityLogger::log('datacenter', 'datacenter.saved', "Saved datacenter {$this->code}");
        $this->showModal = false;
    }

    public function delete(int $id): void
    {
        DataCenter::findOrFail($id)->delete();
    }

    public function render()
    {
        $datacenters = DataCenter::withCount(['racks', 'physicalServers'])
            ->when($this->search, fn ($q) => $q->where('name', 'like', "%{$this->search}%")->orWhere('code', 'like', "%{$this->search}%"))
            ->paginate(10);

        return view('livewire.infrastructure.datacenters-page', ['datacenters' => $datacenters]);
    }
}
