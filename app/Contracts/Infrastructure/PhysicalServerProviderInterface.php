<?php

namespace App\Contracts\Infrastructure;

use App\Models\PhysicalServer;

interface PhysicalServerProviderInterface
{
    public function start(PhysicalServer $server): array;
    public function shutdown(PhysicalServer $server): array;
    public function reboot(PhysicalServer $server): array;
    public function restartAgent(PhysicalServer $server): array;
}
