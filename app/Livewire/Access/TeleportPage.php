<?php

namespace App\Livewire\Access;

use App\Contracts\Infrastructure\TeleportProviderInterface;
use App\Models\TeleportNode;
use App\Models\TeleportRole;
use App\Models\TeleportSession;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Teleport Access Plane')]
class TeleportPage extends Component
{
    public string $reason = 'Routine simulation diagnostics';
    public string $selectedRole = 'infra-admin';
    public string $flashMessage = '';

    public function connect(int $nodeId, TeleportProviderInterface $provider): void
    {
        $node = TeleportNode::findOrFail($nodeId);
        $session = $provider->startSession($node, Auth::user(), $this->selectedRole, $this->reason);
        $this->flashMessage = "Teleport session {$session->session_uuid} active on {$node->hostname}.";
    }

    public function closeSession(int $sessionId, TeleportProviderInterface $provider): void
    {
        $provider->closeSession(TeleportSession::findOrFail($sessionId));
        $this->flashMessage = 'Teleport session closed.';
    }

    public function render()
    {
        return view('livewire.access.teleport-page', [
            'nodes' => TeleportNode::all(),
            'roles' => TeleportRole::all(),
            'sessions' => TeleportSession::with('node')->latest()->take(10)->get(),
        ]);
    }
}
