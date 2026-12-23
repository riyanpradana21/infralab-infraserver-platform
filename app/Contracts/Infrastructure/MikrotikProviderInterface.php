<?php

namespace App\Contracts\Infrastructure;

use App\Models\MikrotikInterface;
use App\Models\MikrotikRouter;

interface MikrotikProviderInterface
{
    public function toggleInterface(MikrotikInterface $interface, bool $enable): array;
    public function createIpAddress(MikrotikRouter $router, array $data): array;
    public function createFirewallRule(MikrotikRouter $router, array $data): array;
    public function restartRouter(MikrotikRouter $router): array;
    public function exportConfig(MikrotikRouter $router): string;
}
