<?php

namespace Database\Seeders;

use App\Models\TerminalSession;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class TerminalSessionSeeder extends Seeder
{
    public function run(): void
    {
        if (TerminalSession::count() > 0) {
            return;
        }

        $user = User::first();
        $session = TerminalSession::create([
            'session_uuid' => (string) Str::uuid(),
            'user_id' => $user?->id,
            'target_type' => 'linux',
            'target_id' => 1,
            'target_name' => 'srv-dell-r750-01.sim.local',
            'current_directory' => '/root',
            'status' => 'closed',
            'last_activity_at' => now()->subMinutes(30),
            'closed_at' => now()->subMinutes(25),
        ]);

        $session->commands()->createMany([
            ['command' => 'uptime', 'output' => '21:15:00 up 21 days, 7:45, 1 user, load average: 0.42, 0.38, 0.31', 'exit_code' => 0],
            ['command' => 'df -h', 'output' => "Filesystem      Size  Used Avail Use% Mounted on\n/dev/nvme0n1p2  1.8T  760G  1.0T  42% /", 'exit_code' => 0],
        ]);
    }
}
