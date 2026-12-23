<?php

namespace App\Livewire\Monitoring;

use App\Models\MonitoringMetric;
use App\Services\MetricsGeneratorService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Infrastructure Metrics')]
class MetricsPage extends Component
{
    public function sampleNow(MetricsGeneratorService $generator): void
    {
        $generator->tick();
    }

    public function render()
    {
        return view('livewire.monitoring.metrics-page', [
            'metrics' => MonitoringMetric::latest('recorded_at')->take(30)->get(),
        ]);
    }
}
