<?php

namespace App\Livewire\Optical;

use App\Models\OltAlarm;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('OLT Alarms')]
class OltAlarmsPage extends Component
{
    public function resolve(int $id): void
    {
        OltAlarm::findOrFail($id)->update(['is_resolved' => true, 'resolved_at' => now()]);
    }

    public function render()
    {
        return view('livewire.optical.olt-alarms-page', [
            'alarms' => OltAlarm::with(['olt', 'onu'])->latest('occurred_at')->get(),
        ]);
    }
}
