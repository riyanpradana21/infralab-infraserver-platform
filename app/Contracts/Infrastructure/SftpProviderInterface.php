<?php

namespace App\Contracts\Infrastructure;

use App\Models\SftpServer;

interface SftpProviderInterface
{
    public function checkHealth(SftpServer $server): array;
    public function ensureUser(SftpServer $server, string $username, string $password, int $quotaMb): array;
    public function listFiles(SftpServer $server, string $path = '/'): array;
    public function uploadFile(SftpServer $server, string $remotePath, string $content, string $username): array;
    public function downloadFile(SftpServer $server, string $remotePath, string $username): array;
    public function deleteFile(SftpServer $server, string $remotePath, string $username): array;
}
