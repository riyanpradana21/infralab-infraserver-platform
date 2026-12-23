<?php

namespace App\Livewire\System;

use App\Models\ApplicationSetting;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Application Settings')]
class SettingsPage extends Component
{
    public function render()
    {
        return view('livewire.system.settings-page', [
            'settings' => ApplicationSetting::all(),
        ]);
    }
}
