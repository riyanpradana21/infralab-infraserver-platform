<?php

namespace App\Services;

use App\Models\ServiceHealthCheck;
use App\Models\SimulationService;
use App\Models\SimulationServiceEvent;
use Illuminate\Support\Facades\Http;

class SimulationHealthService
{
    public function checkAll(): array
    {
        $results = [];
        foreach (SimulationService::all() as $service) {
            $results[$service->service_key] = $this->checkService($service);
        }
        return $results;
    }

    public function checkService(SimulationService $service): array
    {
        $start = microtime(true);
        $status = 'STOPPED';
        $details = 'Service unreachable';
        $uptime = 0;
        $memMb = 0;

        if ($service->endpoint) {
            try {
                $resp = Http::timeout(2)->get($service->endpoint);
                $ms = (int) round((microtime(true) - $start) * 1000);
                if ($resp->successful()) {
                    $json = $resp->json() ?? [];
                    $status = strtoupper((string) ($json['status'] ?? 'RUNNING'));
                    if ($status === 'OK' || $status === '') {
                        $status = 'RUNNING';
                    }
                    $uptime = (int) ($json['uptime_seconds'] ?? 0);
                    $memMb = (float) ($json['memory_mb'] ?? 0);
                    $details = 'Healthy (' . $resp->status() . ')';
                } else {
                    $status = $resp->status() === 503 ? 'WARNING' : 'ERROR';
                    $details = 'HTTP ' . $resp->status();
                }
            } catch (\Throwable $e) {
                $ms = (int) round((microtime(true) - $start) * 1000);
                $status = 'STOPPED';
                $details = $e->getMessage();
            }
        } else {
            $ms = 0;
        }

        $prevStatus = $service->status;
        $service->update([
            'status' => $status,
            'uptime_seconds' => $uptime,
            'memory_mb' => $memMb,
            'last_heartbeat_at' => $status === 'RUNNING' ? now() : $service->last_heartbeat_at,
            'last_error' => $status === 'RUNNING' ? null : $details,
        ]);

        ServiceHealthCheck::create([
            'simulation_service_id' => $service->id,
            'status' => $status,
            'response_time_ms' => $ms,
            'details' => $details,
            'checked_at' => now(),
        ]);

        if ($prevStatus !== $status) {
            SimulationServiceEvent::create([
                'simulation_service_id' => $service->id,
                'event_type' => 'status_changed',
                'severity' => $status === 'RUNNING' ? 'info' : 'warning',
                'message' => "{$service->name} transitioned from {$prevStatus} to {$status}",
                'payload' => ['details' => $details],
            ]);
        }

        return ['status' => $status, 'response_time_ms' => $ms, 'details' => $details];
    }
}
