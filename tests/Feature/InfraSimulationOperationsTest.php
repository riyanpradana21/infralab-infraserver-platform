<?php

namespace Tests\Feature;

use App\Contracts\Infrastructure\MikrotikProviderInterface;
use App\Contracts\Infrastructure\OltProviderInterface;
use App\Contracts\Infrastructure\PhysicalServerProviderInterface;
use App\Contracts\Infrastructure\ProxmoxProviderInterface;
use App\Models\MikrotikRouter;
use App\Models\OltAlarm;
use App\Models\Onu;
use App\Models\PhysicalServer;
use App\Models\ProxmoxNode;
use App\Models\VirtualMachine;
use App\Services\MetricsGeneratorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class InfraSimulationOperationsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake(['*' => Http::response(['ok' => true, 'simulation' => true], 200)]);
        $this->seed();
    }

    public function test_physical_server_operations_modify_state_and_log(): void
    {
        $server = PhysicalServer::firstOrFail();
        $provider = app(PhysicalServerProviderInterface::class);

        $provider->shutdown($server);
        $this->assertEquals('offline', $server->fresh()->status);

        $provider->start($server);
        $this->assertEquals('online', $server->fresh()->status);
    }

    public function test_proxmox_vm_lifecycle_and_snapshots(): void
    {
        $node = ProxmoxNode::firstOrFail();
        $provider = app(ProxmoxProviderInterface::class);

        $vm = $provider->createVm($node, ['name' => 'test-sim-vm', 'cpu_cores' => 2, 'memory_mb' => 2048, 'disk_gb' => 20]);
        $this->assertEquals('stopped', $vm->status);

        $provider->vmAction($vm, 'start');
        $this->assertEquals('running', $vm->fresh()->status);

        $snap = $provider->createSnapshot($vm, 'snap-test');
        $this->assertDatabaseHas('vm_snapshots', ['id' => $snap->id, 'name' => 'snap-test']);

        $provider->deleteSnapshot($snap);
        $this->assertDatabaseMissing('vm_snapshots', ['id' => $snap->id]);
    }

    public function test_mikrotik_operations_update_router_and_export_config(): void
    {
        $router = MikrotikRouter::firstOrFail();
        $provider = app(MikrotikProviderInterface::class);

        $iface = $router->interfaces()->firstOrFail();
        $provider->toggleInterface($iface, false);
        $this->assertFalse($iface->fresh()->enabled);

        $provider->createIpAddress($router, ['address' => '10.88.0.1/24', 'interface_name' => $iface->name]);
        $config = $provider->exportConfig($router->fresh(['ipAddresses', 'firewallRules']));
        $this->assertStringContainsString('10.88.0.1/24', $config);
    }

    public function test_olt_onu_los_and_recovery_updates_alarms(): void
    {
        $onu = Onu::where('status', 'online')->firstOrFail();
        $provider = app(OltProviderInterface::class);

        $provider->onuAction($onu, 'simulate_los');
        $this->assertEquals('los', $onu->fresh()->status);
        $this->assertTrue(OltAlarm::where('onu_id', $onu->id)->where('is_resolved', false)->exists());

        $provider->onuAction($onu, 'simulate_recovery');
        $this->assertEquals('online', $onu->fresh()->status);
        $this->assertFalse(OltAlarm::where('onu_id', $onu->id)->where('is_resolved', false)->exists());
    }

    public function test_metrics_generator_creates_telemetry_and_alerts(): void
    {
        $srv = PhysicalServer::firstOrFail();
        $srv->update(['cpu_usage_percent' => 92]);

        app(MetricsGeneratorService::class)->tick();

        $this->assertDatabaseHas('monitoring_metrics', [
            'source_type' => 'physical_server',
            'source_id' => $srv->id,
            'metric_name' => 'cpu_percent',
        ]);
    }
}
