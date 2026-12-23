<?php

namespace App\Contracts\Infrastructure;

use App\Models\NasDevice;

interface NasProviderInterface
{
    public function checkHealth(NasDevice $nas): array;
    public function listFiles(NasDevice $nas, string $path = ''): array;
    public function createFolder(NasDevice $nas, string $path): array;
    public function uploadFile(NasDevice $nas, string $path, string $content, string $username): array;
    public function downloadFile(NasDevice $nas, string $path, string $username): array;
    public function renameFile(NasDevice $nas, string $from, string $to, string $username): array;
    public function deleteFile(NasDevice $nas, string $path, string $username): array;
    public function simulateFailure(NasDevice $nas): array;
    public function simulateRecovery(NasDevice $nas): array;
}
