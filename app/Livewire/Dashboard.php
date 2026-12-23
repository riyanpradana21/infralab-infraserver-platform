<?php

namespace App\Livewire;

use App\Models\ActivityLog;
use App\Models\MikrotikRouter;
use App\Models\MonitoringAlert;
use App\Models\MonitoringMetric;
use App\Models\NasDevice;
use App\Models\Olt;
use App\Models\OltPonPort;
use App\Models\Onu;
use App\Models\PhysicalServer;
use App\Models\ProxmoxCluster;
use App\Models\ProxmoxNode;
use App\Models\SftpServer;
use App\Models\SimulationService;
use App\Models\VirtualMachine;
use App\Models\LxcContainer;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Infrastructure Overview')]
class Dashboard extends Component
{
    public function render()
    {
        $servers = PhysicalServer::all();
        $vms = VirtualMachine::all();
        $lxcs = LxcContainer::all();
        $routers = MikrotikRouter::with('interfaces')->get();
        $olts = Olt::all();
        $onus = Onu::all();
        $nas = NasDevice::with('storagePools')->first();
        $sftp = SftpServer::first();
        $alerts = MonitoringAlert::where('status', 'active')->latest('triggered_at')->take(6)->get();
        $activities = ActivityLog::with('user')->latest()->take(8)->get();
        $services = SimulationService::all();

        $totalDevices = $servers->count() + $routers->count() + $olts->count() + $onus->count() + ($nas ? 1 : 0) + ($sftp ? 1 : 0);
        $runningDevices = $servers->where('status', 'online')->count()
            + $routers->where('status', 'online')->count()
            + $olts->where('status', 'online')->count()
            + $onus->where('status', 'online')->count();
        $offlineDevices = $servers->where('status', 'offline')->count()
            + $onus->whereIn('status', ['offline', 'disabled', 'los'])->count();
        $warningDevices = $servers->where('status', 'warning')->count() + $onus->where('signal_quality', 'warning')->count();

        $avgCpu = round((float) $servers->avg('cpu_usage_percent'), 1);
        $totalRam = max(1, (int) $servers->sum('ram_total_gb'));
        $usedRam = (int) $servers->sum('ram_used_gb');
        $ramPct = round(($usedRam / $totalRam) * 100, 1);

        $nasTotalGb = max(1, (int) ($nas?->storagePools->sum('total_gb') ?? 1));
        $nasUsedGb = (int) ($nas?->storagePools->sum('used_gb') ?? 0);

        $cpuHistory = MonitoringMetric::where('metric_name', 'cpu_percent')
            ->latest('recorded_at')->take(12)->get()->reverse()->values();

        return view('livewire.dashboard', [
            'totalDevices' => $totalDevices,
            'runningDevices' => $runningDevices,
            'offlineDevices' => $offlineDevices,
            'warningDevices' => $warningDevices,
            'criticalAlerts' => $alerts->where('severity', 'critical')->count(),
            'avgCpu' => $avgCpu,
            'ramPct' => $ramPct,
            'usedRam' => $usedRam,
            'totalRam' => $totalRam,
            'proxmoxClusters' => ProxmoxCluster::count(),
            'proxmoxNodes' => ProxmoxNode::where('status', 'online')->count(),
            'vmsRunning' => $vms->where('status', 'running')->count(),
            'vmsTotal' => $vms->count(),
            'lxcsRunning' => $lxcs->where('status', 'running')->count(),
            'lxcsTotal' => $lxcs->count(),
            'routers' => $routers,
            'oltsOnline' => $olts->where('status', 'online')->count(),
            'ponPortsUp' => OltPonPort::where('status', 'up')->count(),
            'onusOnline' => $onus->where('status', 'online')->count(),
            'onusOffline' => $onus->where('status', '!=', 'online')->count(),
            'sftp' => $sftp,
            'nas' => $nas,
            'nasPct' => round(($nasUsedGb / $nasTotalGb) * 100, 1),
            'nasUsedGb' => $nasUsedGb,
            'nasTotalGb' => $nasTotalGb,
            'alerts' => $alerts,
            'activities' => $activities,
            'services' => $services,
            'cpuLabels' => $cpuHistory->map(fn ($m) => $m->recorded_at->format('H:i'))->all(),
            'cpuValues' => $cpuHistory->map(fn ($m) => (float) $m->metric_value)->all(),
        ]);
    }
}
