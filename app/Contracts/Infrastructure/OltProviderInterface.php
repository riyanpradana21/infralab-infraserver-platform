<?php

namespace App\Contracts\Infrastructure;

use App\Models\Olt;
use App\Models\OltPonPort;
use App\Models\Onu;

interface OltProviderInterface
{
    public function registerOnu(Olt $olt, OltPonPort $port, array $data): Onu;
    public function onuAction(Onu $onu, string $action): array;
}
