<?php

namespace App\Services\SimulationProviders;

use App\Contracts\Infrastructure\TeleportProviderInterface;
use App\Models\TeleportNode;
use App\Models\TeleportSession;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class TeleportSimulationProvider implements TeleportProviderInterface
{
    public function startSession(TeleportNode $node, User $user, string $roleName, string $reason): TeleportSession
    {
        $session = TeleportSession::create([
            'session_uuid' => (string) Str::uuid(),
            'teleport_node_id' => $node->id,
            'user_id' => $user->id,
            'teleport_user' => $user->email,
            'role_name' => $roleName,
            'status' => 'active',
            'access_reason' => $reason,
            'started_at' => now(),
        ]);

        try {
            Http::timeout(2)->post(config('infra.sim_engine_url', 'http://127.0.0.1:8092') . '/api/teleport/session', [
                'session_uuid' => $session->session_uuid,
                'status' => 'active',
            ]);
        } catch (\Throwable) {
        }

        ActivityLogger::log('teleport', 'teleport.session.start', "Started Teleport session to {$node->hostname} ({$roleName})", TeleportSession::class, $session->id, ['target' => $node->hostname]);
        return $session;
    }

    public function closeSession(TeleportSession $session): void
    {
        $session->update(['status' => 'closed', 'ended_at' => now()]);
        ActivityLogger::log('teleport', 'teleport.session.close', "Closed Teleport session {$session->session_uuid}", TeleportSession::class, $session->id, ['target' => $session->node?->hostname]);
    }
}
