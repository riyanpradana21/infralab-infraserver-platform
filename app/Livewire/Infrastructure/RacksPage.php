<?php

namespace App\Livewire\Infrastructure;

use App\Models\Rack;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Server Racks')]
class RacksPage extends Component
{
    use WithPagination;

    public string $search = '';

    public function render()
    {
        $racks = Rack::with(['datacenter', 'devices'])
            ->when($this->search, fn ($q) => $q->where('name', 'like', "%{$this->search}%")->orWhere('code', 'like', "%{$this->search}%"))
            ->paginate(10);

        return view('livewire.infrastructure.racks-page', ['racks' => $racks]);
    }
}
