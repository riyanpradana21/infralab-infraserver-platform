<?php

namespace App\Livewire\Access;

use App\Models\MikrotikRouter;
use App\Models\NasDevice;
use App\Models\Olt;
use App\Models\PhysicalServer;
use App\Models\ProxmoxNode;
use App\Models\TerminalSession;
use App\Services\ActivityLogger;
use App\Services\TerminalInterpreterService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Interactive Simulation Terminal')]
class TerminalPage extends Component
{
    private const TARGET_TYPES = ['linux', 'proxmox', 'mikrotik', 'olt', 'nas'];

    public string $targetType = 'linux';

    public ?int $sessionId = null;

    public string $commandInput = '';

    public function mount(): void
    {
        $active = TerminalSession::where('user_id', Auth::id())->where('status', 'active')->latest()->first();
        if ($active) {
            $this->sessionId = $active->id;
            $this->targetType = $active->target_type;
        } else {
            $this->startSession();
        }
    }

    public function startSession(): void
    {
        $this->validate([
            'targetType' => ['required', Rule::in(self::TARGET_TYPES)],
        ]);

        $currentSession = $this->ownedSession();
        if ($currentSession) {
            $currentSession->update(['status' => 'closed', 'closed_at' => now()]);
        }

        $targetId = null;
        $targetName = '';
        switch ($this->targetType) {
            case 'linux':
                $server = PhysicalServer::first();

                $targetId = $server?->id;
                $targetName = $server?->hostname ?? 'sim-linux.local';
                break;
            case 'proxmox':
                $node = ProxmoxNode::first();

                $targetId = $node?->id;
                $targetName = $node?->name ?? 'pve-jkt-01';
                break;
            case 'mikrotik':
                $router = MikrotikRouter::first();

                $targetId = $router?->id;
                $targetName = $router?->identity ?? 'core-gw-jkt-01';
                break;
            case 'olt':
                $olt = Olt::first();

                $targetId = $olt?->id;
                $targetName = $olt?->name ?? 'olt-huawei-jkt-01';
                break;
            case 'nas':
                $nas = NasDevice::first();

                $targetId = $nas?->id;
                $targetName = $nas?->name ?? 'nas-core-01';
                break;
        }

        $session = TerminalSession::create([
            'session_uuid' => (string) Str::uuid(),
            'user_id' => Auth::id(),
            'target_type' => $this->targetType,
            'target_id' => $targetId,
            'target_name' => $targetName,
            'current_directory' => '/root',
            'status' => 'active',
            'last_activity_at' => now(),
        ]);

        $this->sessionId = $session->id;
        ActivityLogger::log('terminal', 'terminal.session.start', "Started {$this->targetType} terminal session on {$targetName}");
    }

    public function runCommand(TerminalInterpreterService $interpreter): void
    {
        $this->validate([
            'commandInput' => ['nullable', 'string', 'max:255', 'not_regex:/[\r\n]/'],
        ]);

        if (trim($this->commandInput) === '') {
            $this->commandInput = '';

            return;
        }

        $session = $this->ownedSession();
        if (! $session || $session->status !== 'active') {
            $this->sessionId = null;
            $this->startSession();
            $session = $this->ownedSession();
        }

        if (! $session) {
            throw ValidationException::withMessages([
                'commandInput' => 'Unable to open a terminal session for this account.',
            ]);
        }

        $interpreter->execute($session, $this->commandInput);
        $this->commandInput = '';
    }

    public function useSuggestion(string $command): void
    {
        if (! in_array($command, TerminalInterpreterService::suggestions($this->targetType), true)) {
            throw ValidationException::withMessages([
                'commandInput' => 'That command is not available for this environment.',
            ]);
        }

        $this->commandInput = $command;
    }

    public function closeSession(): void
    {
        $session = $this->ownedSession();
        if ($session) {
            $session->update(['status' => 'closed', 'closed_at' => now()]);
        }

        $this->sessionId = null;
    }

    public function render(): View
    {
        $session = $this->ownedSession();
        if ($session) {
            $session->setRelation(
                'commands',
                $session->commands()->latest('id')->limit(80)->get()->reverse()->values(),
            );
        }

        return view('livewire.access.terminal-page', [
            'session' => $session,
            'suggestions' => TerminalInterpreterService::suggestions($this->targetType),
        ]);
    }

    private function ownedSession(): ?TerminalSession
    {
        if (! $this->sessionId) {
            return null;
        }

        return TerminalSession::where('user_id', Auth::id())->find($this->sessionId);
    }
}
