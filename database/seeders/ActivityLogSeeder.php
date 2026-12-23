<?php

namespace Database\Seeders;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Seeder;

class ActivityLogSeeder extends Seeder
{
    public function run(): void
    {
        if (ActivityLog::count() > 0) {
            return;
        }

        $user = User::first();
        ActivityLog::create([
            'user_id' => $user?->id,
            'module' => 'system',
            'action' => 'platform.seeded',
            'description' => 'Initialized simulation laboratory inventory and default RBAC roles.',
            'ip_address' => '127.0.0.1',
        ]);
    }
}
