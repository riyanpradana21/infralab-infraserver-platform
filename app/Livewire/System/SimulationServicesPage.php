<?php

namespace App\Livewire\System;

use App\Models\SimulationService;
use App\Services\SimulationHealthService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Simulation Services')]
class SimulationServicesPage extends Component
{
    public string $flashMessage = '';

    public function checkHealth(SimulationHealthService $health): void
    {
        $health->checkAll();
        $this->flashMessage = 'Queried all simulation service health endpoints.';
    }

    public function render()
    {
        return view('livewire.system.simulation-services-page', [
            'services' => SimulationService::all(),
        ]);
    }
}
