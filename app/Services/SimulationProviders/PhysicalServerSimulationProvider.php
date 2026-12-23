<?php

namespace App\Services\SimulationProviders;

use App\Contracts\Infrastructure\PhysicalServerProviderInterface;
use App\Models\PhysicalServer;
use App\Services\ActivityLogger;
use Illuminate\Support\Facades\Http;

class PhysicalServerSimulationProvider implements PhysicalServerProviderInterface
{
    private function notifyEngine(PhysicalServer $server, string $action): array
    {
        $url = config('infra.sim_engine_url', 'http://127.0.0.1:8092') . '/api/physical-server/action';
        try {
            $resp = Http::timeout(2)->post($url, [
                'server_id' => $server->id,
                'hostname' => $server->hostname,
                'action' => $action,
            ]);
            return $resp->successful() ? $resp->json() : ['ok' => true, 'engine' => 'local-fallback'];
        } catch (\Throwable) {
            return ['ok' => true, 'engine' => 'local-fallback'];
        }
    }

    public function start(PhysicalServer $server): array
    {
        $res = $this->notifyEngine($server, 'start');
        $logs = $server->logs ?? [];
        $logs[] = '[' . now()->format('H:i:s') . '] [SIM] Server powered ON via BMC/iDRAC simulation.';
        $server->update([
            'status' => 'online',
            'health_status' => 'healthy',
            'agent_running' => true,
            'cpu_usage_percent' => 18.5,
            'uptime_seconds' => 1,
            'logs' => array_slice($logs, -25),
        ]);
        ActivityLogger::log('physical_server', 'server.start', "Started simulated server {$server->hostname}", PhysicalServer::class, $server->id, ['target' => $server->hostname]);
        return $res;
    }

    public function shutdown(PhysicalServer $server): array
    {
        $res = $this->notifyEngine($server, 'shutdown');
        $logs = $server->logs ?? [];
        $logs[] = '[' . now()->format('H:i:s') . '] [SIM] Graceful ACPI shutdown completed (host machine untouched).';
        $server->update([
            'status' => 'offline',
            'agent_running' => false,
            'cpu_usage_percent' => 0,
            'uptime_seconds' => 0,
            'logs' => array_slice($logs, -25),
        ]);
        ActivityLogger::log('physical_server', 'server.shutdown', "Shut down simulated server {$server->hostname}", PhysicalServer::class, $server->id, ['target' => $server->hostname, 'severity' => 'warning']);
        return $res;
    }

    public function reboot(PhysicalServer $server): array
    {
        $res = $this->notifyEngine($server, 'reboot');
        $logs = $server->logs ?? [];
        $logs[] = '[' . now()->format('H:i:s') . '] [SIM] Server rebooted cleanly.';
        $server->update([
            'status' => 'online',
            'agent_running' => true,
            'uptime_seconds' => 1,
            'logs' => array_slice($logs, -25),
        ]);
        ActivityLogger::log('physical_server', 'server.reboot', "Rebooted simulated server {$server->hostname}", PhysicalServer::class, $server->id, ['target' => $server->hostname]);
        return $res;
    }

    public function restartAgent(PhysicalServer $server): array
    {
        $res = $this->notifyEngine($server, 'restart_agent');
        $logs = $server->logs ?? [];
        $logs[] = '[' . now()->format('H:i:s') . '] [SIM] Telemetry monitoring agent restarted.';
        $server->update([
            'agent_running' => true,
            'logs' => array_slice($logs, -25),
        ]);
        ActivityLogger::log('physical_server', 'server.restart_agent', "Restarted monitoring agent on {$server->hostname}", PhysicalServer::class, $server->id, ['target' => $server->hostname]);
        return $res;
    }
}
