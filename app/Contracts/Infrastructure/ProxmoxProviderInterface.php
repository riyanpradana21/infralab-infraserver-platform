<?php

namespace App\Contracts\Infrastructure;

use App\Models\ProxmoxNode;
use App\Models\VirtualMachine;
use App\Models\VmSnapshot;

interface ProxmoxProviderInterface
{
    public function createVm(ProxmoxNode $node, array $data): VirtualMachine;
    public function vmAction(VirtualMachine $vm, string $action): array;
    public function createSnapshot(VirtualMachine $vm, string $name, ?string $description = null, bool $includeRam = false): VmSnapshot;
    public function deleteSnapshot(VmSnapshot $snapshot): void;
}
