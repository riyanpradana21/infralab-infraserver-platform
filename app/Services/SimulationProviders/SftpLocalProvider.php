<?php

namespace App\Services\SimulationProviders;

use App\Contracts\Infrastructure\SftpProviderInterface;
use App\Models\SftpServer;
use App\Models\SftpTransfer;
use App\Services\ActivityLogger;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

class SftpLocalProvider implements SftpProviderInterface
{
    private function safePath(string $path): string
    {
        $clean = trim(str_replace('\\', '/', $path), '/');
        if (str_contains($clean, '..')) {
            throw new \InvalidArgumentException('Invalid SFTP path: traversal is forbidden.');
        }
        return $clean;
    }

    public function checkHealth(SftpServer $server): array
    {
        try {
            $resp = Http::timeout(2)->get(rtrim($server->api_url, '/') . '/healthz');
            $ok = $resp->successful();
            $server->update(['status' => $ok ? 'online' : 'offline']);
            return ['online' => $ok, 'status_code' => $resp->status()];
        } catch (\Throwable $e) {
            $server->update(['status' => 'offline']);
            return ['online' => false, 'error' => $e->getMessage()];
        }
    }

    public function ensureUser(SftpServer $server, string $username, string $password, int $quotaMb): array
    {
        // Local SFTPGo API integration (server-side only; admin credentials never exposed to browser)
        $adminUser = config('infra.sftp_admin_user', 'sftpadmin');
        $adminPass = config('infra.sftp_admin_password', 'InfraSftpAdmin2026!');
        try {
            $tokenResp = Http::timeout(3)->withBasicAuth($adminUser, $adminPass)->get(rtrim($server->api_url, '/') . '/api/v2/token');
            if ($tokenResp->successful()) {
                $token = $tokenResp->json('access_token');
                Http::timeout(3)->withToken($token)->post(rtrim($server->api_url, '/') . '/api/v2/users', [
                    'username' => $username,
                    'password' => $password,
                    'status' => 1,
                    'home_dir' => "/srv/sftpgo/data/{$username}",
                    'quota_size' => $quotaMb * 1024 * 1024,
                    'permissions' => ['/' => ['*']],
                ]);
            }
        } catch (\Throwable) {
        }

        return ['ok' => true, 'username' => $username];
    }

    public function listFiles(SftpServer $server, string $path = '/'): array
    {
        $rel = $this->safePath($path);
        $disk = Storage::disk('local');
        $base = 'sim-sftp' . ($rel !== '' ? '/' . $rel : '');
        if (! $disk->exists($base)) {
            $disk->makeDirectory($base);
        }

        $items = [];
        foreach ($disk->directories($base) as $dir) {
            $items[] = [
                'name' => basename($dir),
                'type' => 'directory',
                'size' => 0,
                'path' => ltrim(str_replace('sim-sftp/', '', $dir), '/'),
            ];
        }
        foreach ($disk->files($base) as $file) {
            $items[] = [
                'name' => basename($file),
                'type' => 'file',
                'size' => $disk->size($file),
                'path' => ltrim(str_replace('sim-sftp/', '', $file), '/'),
            ];
        }
        return $items;
    }

    public function uploadFile(SftpServer $server, string $remotePath, string $content, string $username): array
    {
        $rel = $this->safePath($remotePath);
        Storage::disk('local')->put('sim-sftp/' . $rel, $content);

        SftpTransfer::create([
            'sftp_server_id' => $server->id,
            'username' => $username,
            'direction' => 'upload',
            'file_path' => '/' . $rel,
            'file_size_bytes' => strlen($content),
            'status' => 'completed',
            'client_ip' => request()?->ip() ?? '127.0.0.1',
        ]);

        ActivityLogger::log('sftp', 'sftp.upload', "Uploaded /{$rel} via SFTP ({$username})", SftpServer::class, $server->id, ['target' => $server->name]);
        return ['uploaded' => true, 'path' => '/' . $rel, 'size' => strlen($content)];
    }

    public function downloadFile(SftpServer $server, string $remotePath, string $username): array
    {
        $rel = $this->safePath($remotePath);
        $full = 'sim-sftp/' . $rel;
        if (! Storage::disk('local')->exists($full)) {
            throw new \RuntimeException("SFTP file not found: /{$rel}");
        }
        $content = Storage::disk('local')->get($full);

        SftpTransfer::create([
            'sftp_server_id' => $server->id,
            'username' => $username,
            'direction' => 'download',
            'file_path' => '/' . $rel,
            'file_size_bytes' => strlen($content),
            'status' => 'completed',
            'client_ip' => request()?->ip() ?? '127.0.0.1',
        ]);

        return ['path' => '/' . $rel, 'content' => $content, 'size' => strlen($content)];
    }

    public function deleteFile(SftpServer $server, string $remotePath, string $username): array
    {
        $rel = $this->safePath($remotePath);
        $full = 'sim-sftp/' . $rel;
        if (Storage::disk('local')->exists($full)) {
            Storage::disk('local')->delete($full);
        }
        SftpTransfer::create([
            'sftp_server_id' => $server->id,
            'username' => $username,
            'direction' => 'delete',
            'file_path' => '/' . $rel,
            'file_size_bytes' => 0,
            'status' => 'completed',
            'client_ip' => request()?->ip() ?? '127.0.0.1',
        ]);
        ActivityLogger::log('sftp', 'sftp.delete', "Deleted /{$rel} via SFTP", SftpServer::class, $server->id, ['target' => $server->name]);
        return ['deleted' => true, 'path' => '/' . $rel];
    }
}
