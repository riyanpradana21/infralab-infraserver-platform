<?php

namespace App\Http\Controllers\Api;

use App\Contracts\Infrastructure\OltProviderInterface;
use App\Contracts\Infrastructure\PhysicalServerProviderInterface;
use App\Contracts\Infrastructure\ProxmoxProviderInterface;
use App\Http\Controllers\Controller;
use App\Models\MikrotikRouter;
use App\Models\MonitoringAlert;
use App\Models\Onu;
use App\Models\PhysicalServer;
use App\Models\ProxmoxNode;
use App\Models\SimulationService;
use App\Models\VirtualMachine;
use App\Services\SimulationHealthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SimulationApiController extends Controller
{
    public function health(SimulationHealthService $healthService): JsonResponse
    {
        $results = $healthService->checkAll();
        return response()->json([
            'platform' => 'infra-sim-platform',
            'simulation_mode' => true,
            'services' => $results,
            'records' => SimulationService::all(['service_key', 'name', 'status', 'uptime_seconds', 'last_heartbeat_at']),
        ]);
    }

    public function dashboardSummary(): JsonResponse
    {
        return response()->json([
            'simulation_mode' => true,
            'physical_servers' => PhysicalServer::count(),
            'vms_running' => VirtualMachine::where('status', 'running')->count(),
            'mikrotik_routers' => MikrotikRouter::count(),
            'onus_online' => Onu::where('status', 'online')->count(),
            'active_alerts' => MonitoringAlert::where('status', 'active')->count(),
        ]);
    }

    public function physicalServerAction(Request $request, PhysicalServer $server, PhysicalServerProviderInterface $provider): JsonResponse
    {
        $validated = $request->validate(['action' => 'required|in:start,shutdown,reboot,restart_agent']);
        $res = match ($validated['action']) {
            'start' => $provider->start($server),
            'shutdown' => $provider->shutdown($server),
            'reboot' => $provider->reboot($server),
            'restart_agent' => $provider->restartAgent($server),
        };
        return response()->json(['server' => $server->fresh(), 'result' => $res]);
    }

    public function proxmoxNodes(): JsonResponse
    {
        return response()->json(['data' => ProxmoxNode::with(['virtualMachines', 'lxcContainers'])->get()]);
    }

    public function proxmoxVmAction(Request $request, VirtualMachine $vm, ProxmoxProviderInterface $provider): JsonResponse
    {
        $validated = $request->validate(['action' => 'required|in:start,stop,shutdown,reboot,restart']);
        $res = $provider->vmAction($vm, $validated['action']);
        return response()->json(['vm' => $vm->fresh(), 'result' => $res]);
    }

    public function oltOnuAction(Request $request, Onu $onu, OltProviderInterface $provider): JsonResponse
    {
        $validated = $request->validate(['action' => 'required|in:enable,disable,simulate_los,simulate_recovery']);
        $res = $provider->onuAction($onu, $validated['action']);
        return response()->json(['onu' => $onu->fresh(), 'result' => $res]);
    }
}
