<?php

namespace App\Contracts\Infrastructure;

use App\Models\TeleportNode;
use App\Models\TeleportSession;
use App\Models\User;

interface TeleportProviderInterface
{
    public function startSession(TeleportNode $node, User $user, string $roleName, string $reason): TeleportSession;
    public function closeSession(TeleportSession $session): void;
}
