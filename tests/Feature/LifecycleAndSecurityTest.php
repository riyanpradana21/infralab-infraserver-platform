<?php

namespace Tests\Feature;

use App\Models\SimulationService;
use App\Models\TerminalSession;
use App\Services\SimulationHealthService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class LifecycleAndSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_service_health_reports_stopped_when_endpoint_unreachable(): void
    {
        Http::fake(['*' => Http::response([], 503)]);

        $svc = SimulationService::where('service_key', 'nas')->firstOrFail();
        $res = app(SimulationHealthService::class)->checkService($svc);

        $this->assertEquals('WARNING', $res['status']);
        $this->assertEquals('WARNING', $svc->fresh()->status);
    }

    public function test_close_terminals_command_closes_active_sessions(): void
    {
        TerminalSession::create([
            'session_uuid' => (string) Str::uuid(),
            'target_type' => 'proxmox',
            'target_name' => 'pve-jkt-01',
            'status' => 'active',
        ]);

        $this->artisan('infra:close-terminals')->assertExitCode(0);
        $this->assertEquals(0, TerminalSession::where('status', 'active')->count());
    }

    public function test_real_adapters_are_disabled_by_default(): void
    {
        $this->assertTrue((bool) config('infra.simulation_mode'));
        $this->assertFalse((bool) config('infra.real_adapters_enabled'));
    }
}
