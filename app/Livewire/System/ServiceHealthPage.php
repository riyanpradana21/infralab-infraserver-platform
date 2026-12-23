<?php

namespace App\Livewire\System;

use App\Models\ServiceHealthCheck;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Service Health History')]
class ServiceHealthPage extends Component
{
    public function render()
    {
        return view('livewire.system.service-health-page', [
            'checks' => ServiceHealthCheck::with('service')->latest('checked_at')->take(40)->get(),
        ]);
    }
}
