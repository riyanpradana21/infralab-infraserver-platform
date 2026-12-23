<?php

namespace Database\Seeders;

use App\Models\TeleportNode;
use App\Models\TeleportRole;
use App\Models\TeleportSession;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class TeleportSeeder extends Seeder
{
    public function run(): void
    {
        $nodes = [
            ['hostname' => 'srv-dell-r750-01.sim.local', 'cluster_name' => 'sim-teleport.local', 'node_type' => 'ssh', 'ip_address' => '10.10.1.11', 'status' => 'online', 'labels' => ['env' => 'sim', 'dc' => 'jkt-01'], 'last_heartbeat_at' => now()],
            ['hostname' => 'pve-jkt-01.sim.local', 'cluster_name' => 'sim-teleport.local', 'node_type' => 'ssh', 'ip_address' => '10.10.1.11', 'status' => 'online', 'labels' => ['role' => 'hypervisor'], 'last_heartbeat_at' => now()],
            ['hostname' => 'mysql-sim-db.sim.local', 'cluster_name' => 'sim-teleport.local', 'node_type' => 'db', 'ip_address' => '127.0.0.1', 'status' => 'online', 'labels' => ['engine' => 'mysql8'], 'last_heartbeat_at' => now()],
        ];

        foreach ($nodes as $n) {
            TeleportNode::updateOrCreate(['hostname' => $n['hostname']], $n);
        }

        TeleportRole::updateOrCreate(['name' => 'infra-admin'], ['max_session_ttl' => '8h', 'allowed_logins' => ['root', 'ubuntu', 'admin'], 'node_labels' => ['env' => 'sim'], 'require_session_mfa' => false]);
        TeleportRole::updateOrCreate(['name' => 'readonly-auditor'], ['max_session_ttl' => '2h', 'allowed_logins' => ['viewer'], 'node_labels' => ['env' => 'sim'], 'require_session_mfa' => true]);

        $node = TeleportNode::first();
        $user = User::first();
        if ($node && TeleportSession::count() === 0) {
            TeleportSession::create([
                'session_uuid' => (string) Str::uuid(),
                'teleport_node_id' => $node->id,
                'user_id' => $user?->id,
                'teleport_user' => 'admin@infra.local',
                'role_name' => 'infra-admin',
                'status' => 'closed',
                'access_reason' => 'Scheduled kernel patch verification',
                'started_at' => now()->subHours(2),
                'ended_at' => now()->subHours(1),
            ]);
        }
    }
}
