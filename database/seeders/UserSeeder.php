<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $adminRole = Role::where('slug', 'super-admin')->first();
        $infraRole = Role::where('slug', 'infra-engineer')->first();
        $netRole = Role::where('slug', 'network-engineer')->first();
        $viewerRole = Role::where('slug', 'viewer')->first();

        $users = [
            ['name' => 'Platform Admin', 'email' => 'admin@infra.local', 'password' => Hash::make('Admin123!'), 'role_id' => $adminRole?->id, 'is_active' => true],
            ['name' => 'DevOps Engineer', 'email' => 'devops@infra.local', 'password' => Hash::make('DevOps123!'), 'role_id' => $infraRole?->id, 'is_active' => true],
            ['name' => 'NOC Engineer', 'email' => 'noc@infra.local', 'password' => Hash::make('Noc123!'), 'role_id' => $netRole?->id, 'is_active' => true],
            ['name' => 'Audit Viewer', 'email' => 'viewer@infra.local', 'password' => Hash::make('Viewer123!'), 'role_id' => $viewerRole?->id, 'is_active' => true],
        ];

        foreach ($users as $u) {
            User::updateOrCreate(['email' => $u['email']], $u);
        }
    }
}
