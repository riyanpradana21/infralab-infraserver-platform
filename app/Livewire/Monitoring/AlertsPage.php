<?php

namespace App\Livewire\Monitoring;

use App\Models\MonitoringAlert;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Monitoring Alerts')]
class AlertsPage extends Component
{
    public function acknowledge(int $id): void
    {
        MonitoringAlert::findOrFail($id)->update(['status' => 'acknowledged']);
    }

    public function resolve(int $id): void
    {
        MonitoringAlert::findOrFail($id)->update(['status' => 'resolved', 'resolved_at' => now()]);
    }

    public function render()
    {
        return view('livewire.monitoring.alerts-page', [
            'alerts' => MonitoringAlert::latest('triggered_at')->get(),
        ]);
    }
}
