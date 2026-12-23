<?php

namespace App\Services\SimulationProviders;

use App\Contracts\Infrastructure\NasProviderInterface;
use App\Models\NasDevice;
use App\Models\NasFileActivity;
use App\Services\ActivityLogger;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

class NasLocalProvider implements NasProviderInterface
{
    private function safePath(string $path): string
    {
        $clean = trim(str_replace('\\', '/', $path), '/');
        if (str_contains($clean, '..')) {
            throw new \InvalidArgumentException('Invalid NAS path: traversal is forbidden.');
        }
        return $clean;
    }

    private function baseUrl(NasDevice $nas): string
    {
        return rtrim($nas->api_url ?: config('infra.nas_service_url', 'http://127.0.0.1:8091'), '/');
    }

    public function checkHealth(NasDevice $nas): array
    {
        try {
            $resp = Http::timeout(2)->get($this->baseUrl($nas) . '/health');
            $data = $resp->json() ?? [];
            $nas->update([
                'status' => $resp->successful() ? 'online' : 'warning',
                'health_status' => ($data['simulated_disk_failed'] ?? false) ? 'degraded' : 'healthy',
            ]);
            return $data;
        } catch (\Throwable $e) {
            $nas->update(['status' => 'offline']);
            return ['status' => 'STOPPED', 'error' => $e->getMessage()];
        }
    }

    public function listFiles(NasDevice $nas, string $path = ''): array
    {
        $rel = $this->safePath($path);
        try {
            $resp = Http::timeout(3)->get($this->baseUrl($nas) . '/api/nas/files', ['path' => $rel]);
            if ($resp->successful()) {
                return $resp->json('items', []);
            }
        } catch (\Throwable) {
        }

        // Fallback to isolated local disk when running tests without Docker container
        $disk = Storage::disk('local');
        $base = 'sim-nas' . ($rel !== '' ? '/' . $rel : '');
        if (! $disk->exists($base)) {
            $disk->makeDirectory($base);
        }
        $items = [];
        foreach ($disk->directories($base) as $dir) {
            $items[] = ['name' => basename($dir), 'type' => 'directory', 'size' => 0, 'path' => ltrim(str_replace('sim-nas/', '', $dir), '/')];
        }
        foreach ($disk->files($base) as $file) {
            $items[] = ['name' => basename($file), 'type' => 'file', 'size' => $disk->size($file), 'path' => ltrim(str_replace('sim-nas/', '', $file), '/')];
        }
        return $items;
    }

    public function createFolder(NasDevice $nas, string $path): array
    {
        $rel = $this->safePath($path);
        try {
            $resp = Http::timeout(3)->post($this->baseUrl($nas) . '/api/nas/folders', ['path' => $rel]);
            if ($resp->successful()) {
                return $resp->json();
            }
        } catch (\Throwable) {
        }
        Storage::disk('local')->makeDirectory('sim-nas/' . $rel);
        return ['created' => true, 'path' => $rel];
    }

    public function uploadFile(NasDevice $nas, string $path, string $content, string $username): array
    {
        $rel = $this->safePath($path);
        try {
            $resp = Http::timeout(5)->post($this->baseUrl($nas) . '/api/nas/files', [
                'path' => $rel,
                'content_base64' => base64_encode($content),
            ]);
            if ($resp->successful()) {
                $this->logNasActivity($nas, $username, 'upload', $rel, strlen($content));
                return $resp->json();
            }
            if ($resp->status() === 503) {
                throw new \RuntimeException($resp->json('error', 'NAS pool degraded'));
            }
        } catch (\RuntimeException $e) {
            throw $e;
        } catch (\Throwable) {
        }

        Storage::disk('local')->put('sim-nas/' . $rel, $content);
        $this->logNasActivity($nas, $username, 'upload', $rel, strlen($content));
        return ['uploaded' => true, 'path' => $rel, 'size' => strlen($content)];
    }

    public function downloadFile(NasDevice $nas, string $path, string $username): array
    {
        $rel = $this->safePath($path);
        try {
            $resp = Http::timeout(5)->get($this->baseUrl($nas) . '/api/nas/files/download', ['path' => $rel]);
            if ($resp->successful()) {
                $content = base64_decode($resp->json('content_base64', ''));
                $this->logNasActivity($nas, $username, 'download', $rel, strlen($content));
                return ['path' => $rel, 'content' => $content, 'size' => strlen($content)];
            }
        } catch (\Throwable) {
        }

        $full = 'sim-nas/' . $rel;
        if (! Storage::disk('local')->exists($full)) {
            throw new \RuntimeException("NAS file not found: {$rel}");
        }
        $content = Storage::disk('local')->get($full);
        $this->logNasActivity($nas, $username, 'download', $rel, strlen($content));
        return ['path' => $rel, 'content' => $content, 'size' => strlen($content)];
    }

    public function renameFile(NasDevice $nas, string $from, string $to, string $username): array
    {
        $src = $this->safePath($from);
        $dst = $this->safePath($to);
        try {
            $resp = Http::timeout(3)->patch($this->baseUrl($nas) . '/api/nas/files/rename', ['from' => $src, 'to' => $dst]);
            if ($resp->successful()) {
                $this->logNasActivity($nas, $username, 'rename', "{$src} -> {$dst}", 0);
                return $resp->json();
            }
        } catch (\Throwable) {
        }

        Storage::disk('local')->move('sim-nas/' . $src, 'sim-nas/' . $dst);
        $this->logNasActivity($nas, $username, 'rename', "{$src} -> {$dst}", 0);
        return ['renamed' => true, 'from' => $src, 'to' => $dst];
    }

    public function deleteFile(NasDevice $nas, string $path, string $username): array
    {
        $rel = $this->safePath($path);
        try {
            $resp = Http::timeout(3)->delete($this->baseUrl($nas) . '/api/nas/files', ['path' => $rel]);
            if ($resp->successful()) {
                $this->logNasActivity($nas, $username, 'delete', $rel, 0);
                return $resp->json();
            }
        } catch (\Throwable) {
        }

        Storage::disk('local')->delete('sim-nas/' . $rel);
        $this->logNasActivity($nas, $username, 'delete', $rel, 0);
        return ['deleted' => true, 'path' => $rel];
    }

    public function simulateFailure(NasDevice $nas): array
    {
        try {
            Http::timeout(2)->post($this->baseUrl($nas) . '/api/nas/simulate-failure');
        } catch (\Throwable) {
        }
        $nas->update(['health_status' => 'degraded']);
        $nas->storagePools()->update(['status' => 'degraded']);
        ActivityLogger::log('nas', 'nas.disk_failure', "Simulated RAID disk failure on {$nas->name}", NasDevice::class, $nas->id, ['target' => $nas->name, 'severity' => 'critical']);
        return ['status' => 'WARNING', 'simulated_disk_failed' => true];
    }

    public function simulateRecovery(NasDevice $nas): array
    {
        try {
            Http::timeout(2)->post($this->baseUrl($nas) . '/api/nas/simulate-recovery');
        } catch (\Throwable) {
        }
        $nas->update(['health_status' => 'healthy']);
        $nas->storagePools()->update(['status' => 'healthy']);
        ActivityLogger::log('nas', 'nas.disk_recovery', "Simulated RAID recovery completed on {$nas->name}", NasDevice::class, $nas->id, ['target' => $nas->name]);
        return ['status' => 'RUNNING', 'simulated_disk_failed' => false];
    }

    private function logNasActivity(NasDevice $nas, string $username, string $action, string $path, int $size): void
    {
        NasFileActivity::create([
            'nas_device_id' => $nas->id,
            'username' => $username,
            'action' => $action,
            'file_path' => $path,
            'file_size_bytes' => $size,
        ]);
        ActivityLogger::log('nas', "nas.{$action}", "NAS {$action}: {$path}", NasDevice::class, $nas->id, ['target' => $nas->name]);
    }
}
