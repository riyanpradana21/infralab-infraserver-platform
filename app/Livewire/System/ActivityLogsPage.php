<?php

namespace App\Livewire\System;

use App\Models\ActivityLog;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Activity Logs')]
class ActivityLogsPage extends Component
{
    use WithPagination;

    public string $search = '';

    public function render()
    {
        return view('livewire.system.activity-logs-page', [
            'logs' => ActivityLog::with('user')
                ->when($this->search, fn ($q) => $q->where('description', 'like', "%{$this->search}%")->orWhere('module', 'like', "%{$this->search}%"))
                ->latest()->paginate(20),
        ]);
    }
}
