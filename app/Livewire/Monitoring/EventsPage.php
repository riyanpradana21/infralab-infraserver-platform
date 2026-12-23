<?php

namespace App\Livewire\Monitoring;

use App\Models\MonitoringEvent;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Monitoring Events')]
class EventsPage extends Component
{
    public function render()
    {
        return view('livewire.monitoring.events-page', [
            'events' => MonitoringEvent::latest('occurred_at')->take(40)->get(),
        ]);
    }
}
