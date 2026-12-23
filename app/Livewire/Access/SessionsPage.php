<?php

namespace App\Livewire\Access;

use App\Models\TeleportSession;
use App\Models\TerminalSession;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Access & Terminal Sessions')]
class SessionsPage extends Component
{
    public function render()
    {
        return view('livewire.access.sessions-page', [
            'terminalSessions' => TerminalSession::with('user')->withCount('commands')->latest()->take(20)->get(),
            'teleportSessions' => TeleportSession::with(['node', 'user'])->latest()->take(20)->get(),
        ]);
    }
}
