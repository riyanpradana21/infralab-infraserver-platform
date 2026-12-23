<?php

namespace Tests\Feature;

use App\Contracts\Infrastructure\NasProviderInterface;
use App\Contracts\Infrastructure\SftpProviderInterface;
use App\Livewire\Access\TerminalPage;
use App\Models\MikrotikDhcpLease;
use App\Models\MikrotikPppoeSession;
use App\Models\MikrotikRouter;
use App\Models\NasDevice;
use App\Models\PhysicalServer;
use App\Models\ProxmoxNode;
use App\Models\SftpServer;
use App\Models\TerminalCommand;
use App\Models\TerminalSession;
use App\Models\User;
use App\Models\VirtualMachine;
use App\Services\TerminalInterpreterService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class StorageAndTerminalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Http::fake(['*' => Http::response([], 500)]); // exercise isolated local storage fallback
        $this->seed();
    }

    public function test_sftp_upload_download_and_path_traversal_protection(): void
    {
        $server = SftpServer::firstOrFail();
        $provider = app(SftpProviderInterface::class);

        $provider->uploadFile($server, 'backups/test.txt', 'hello-sftp', 'infra_sftp');
        $downloaded = $provider->downloadFile($server, 'backups/test.txt', 'infra_sftp');
        $this->assertEquals('hello-sftp', $downloaded['content']);

        $this->expectException(\InvalidArgumentException::class);
        $provider->uploadFile($server, '../etc/passwd', 'bad', 'infra_sftp');
    }

    public function test_nas_file_operations_and_failure_simulation(): void
    {
        $nas = NasDevice::firstOrFail();
        $provider = app(NasProviderInterface::class);

        $provider->createFolder($nas, 'iso-images');
        $provider->uploadFile($nas, 'iso-images/readme.txt', 'nas-data', 'nas_admin');
        $res = $provider->downloadFile($nas, 'iso-images/readme.txt', 'nas_admin');
        $this->assertEquals('nas-data', $res['content']);

        $provider->simulateFailure($nas);
        $this->assertEquals('degraded', $nas->fresh()->health_status);

        $provider->simulateRecovery($nas);
        $this->assertEquals('healthy', $nas->fresh()->health_status);
    }

    public function test_terminal_interpreter_executes_safe_commands_and_blocks_injection(): void
    {
        $session = TerminalSession::create([
            'session_uuid' => (string) Str::uuid(),
            'target_type' => 'linux',
            'target_id' => 1,
            'target_name' => 'srv-dell-r750-01.sim.local',
            'current_directory' => '/root',
            'status' => 'active',
        ]);

        $interpreter = app(TerminalInterpreterService::class);
        $ok = $interpreter->execute($session, 'uptime');
        $this->assertEquals(0, $ok->exit_code);
        $this->assertStringContainsString('load average', $ok->output);

        $blocked = $interpreter->execute($session, 'ls; rm -rf /');
        $this->assertEquals(126, $blocked->exit_code);
        $this->assertStringContainsString('disabled', $blocked->output);
    }

    public function test_linux_terminal_supports_arguments_virtual_files_and_database_inspection(): void
    {
        $session = TerminalSession::create([
            'session_uuid' => (string) Str::uuid(),
            'target_type' => 'linux',
            'target_name' => 'sim-linux.local',
            'current_directory' => '/root',
            'status' => 'active',
        ]);
        $interpreter = app(TerminalInterpreterService::class);

        $interpreter->execute($session, 'cd /etc');
        $listing = $interpreter->execute($session->fresh(), 'ls -la');
        $hostname = $interpreter->execute($session->fresh(), 'cat hostname');
        $matchedLines = $interpreter->execute($session->fresh(), 'grep -i ubuntu os-release');
        $tables = $interpreter->execute($session->fresh(), 'mysql -e "SHOW TABLES"');
        $mysqlCount = $interpreter->execute($session->fresh(), 'mysql -e "SELECT COUNT(*) FROM users"');
        $userCount = $interpreter->execute($session->fresh(), 'db:count users');

        $this->assertSame('/etc', $session->fresh()->current_directory);
        $this->assertStringContainsString('os-release', $listing->output);
        $this->assertSame(PhysicalServer::firstOrFail()->hostname, $hostname->output);
        $this->assertStringContainsString('ID=ubuntu', $matchedLines->output);
        $this->assertStringContainsString('terminal_commands', $tables->output);
        $this->assertSame(0, $mysqlCount->exit_code, $mysqlCount->output);
        $this->assertStringContainsString('COUNT(*)', $mysqlCount->output);
        $this->assertSame(0, $userCount->exit_code);
        $this->assertStringContainsString('users: ', $userCount->output);
    }

    public function test_mysql_terminal_rejects_sql_outside_read_only_allowlist(): void
    {
        $session = TerminalSession::create([
            'session_uuid' => (string) Str::uuid(),
            'target_type' => 'linux',
            'target_name' => 'sim-linux.local',
            'current_directory' => '/root',
            'status' => 'active',
        ]);
        $interpreter = app(TerminalInterpreterService::class);

        $result = $interpreter->execute($session, 'mysql -e "DROP TABLE users"');

        $this->assertSame(126, $result->exit_code);
        $this->assertStringContainsString('read-only', $result->output);
        $this->assertTrue(DB::getSchemaBuilder()->hasTable('users'));
    }

    public function test_device_terminal_commands_read_current_proxmox_and_router_records(): void
    {
        $node = ProxmoxNode::firstOrFail();
        $vm = VirtualMachine::firstOrFail();
        $proxmoxSession = TerminalSession::create([
            'session_uuid' => (string) Str::uuid(),
            'target_type' => 'proxmox',
            'target_id' => $node->id,
            'target_name' => $node->name,
            'current_directory' => '/',
            'status' => 'active',
        ]);
        $router = MikrotikRouter::firstOrFail();
        $lease = MikrotikDhcpLease::where('mikrotik_router_id', $router->id)->firstOrFail();
        $pppoeSession = MikrotikPppoeSession::where('mikrotik_router_id', $router->id)->firstOrFail();
        $routerSession = TerminalSession::create([
            'session_uuid' => (string) Str::uuid(),
            'target_type' => 'mikrotik',
            'target_id' => $router->id,
            'target_name' => $router->identity,
            'current_directory' => '/',
            'status' => 'active',
        ]);
        $interpreter = app(TerminalInterpreterService::class);

        $vmStatus = $interpreter->execute($proxmoxSession, "qm status {$vm->vmid}");
        $dhcpLeases = $interpreter->execute($routerSession, '/ip dhcp-server lease print');
        $activePppoe = $interpreter->execute($routerSession, '/ppp active print');

        $this->assertSame("status: {$vm->status}", $vmStatus->output);
        $this->assertSame(0, $dhcpLeases->exit_code);
        $this->assertStringContainsString($lease->ip_address, $dhcpLeases->output);
        $this->assertSame(0, $activePppoe->exit_code);
        $this->assertStringContainsString($pppoeSession->username, $activePppoe->output);
    }

    public function test_terminal_prunes_old_command_history_and_keeps_recent_output(): void
    {
        $session = TerminalSession::create([
            'session_uuid' => (string) Str::uuid(),
            'target_type' => 'linux',
            'target_name' => 'sim-linux.local',
            'current_directory' => '/root',
            'status' => 'active',
        ]);
        $now = now();
        $records = collect(range(1, 205))->map(fn (int $number): array => [
            'terminal_session_id' => $session->id,
            'command' => "old-command-{$number}",
            'output' => '',
            'exit_code' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ])->all();
        TerminalCommand::insert($records);

        app(TerminalInterpreterService::class)->execute($session, 'whoami');

        $this->assertSame(200, $session->commands()->count());
        $this->assertDatabaseMissing('terminal_commands', [
            'terminal_session_id' => $session->id,
            'command' => 'old-command-1',
        ]);
        $this->assertDatabaseHas('terminal_commands', [
            'terminal_session_id' => $session->id,
            'command' => 'whoami',
        ]);
    }

    public function test_terminal_session_commands_are_scoped_to_the_signed_in_user(): void
    {
        $admin = User::where('email', 'admin@infra.local')->firstOrFail();
        $otherUser = User::where('email', 'devops@infra.local')->firstOrFail();
        $foreignSession = TerminalSession::create([
            'session_uuid' => (string) Str::uuid(),
            'user_id' => $otherUser->id,
            'target_type' => 'linux',
            'target_name' => 'private-sim-host',
            'current_directory' => '/root',
            'status' => 'active',
        ]);
        $foreignSession->commands()->create([
            'command' => 'private-command',
            'output' => 'PRIVATE_TERMINAL_OUTPUT',
            'exit_code' => 0,
        ]);

        Livewire::actingAs($admin)
            ->test(TerminalPage::class)
            ->assertDontSee('PRIVATE_TERMINAL_OUTPUT')
            ->set('sessionId', $foreignSession->id)
            ->set('commandInput', 'whoami')
            ->call('runCommand')
            ->assertDontSee('PRIVATE_TERMINAL_OUTPUT');

        $this->assertSame('active', $foreignSession->fresh()->status);
        $this->assertSame(1, $foreignSession->commands()->count());
    }
}
