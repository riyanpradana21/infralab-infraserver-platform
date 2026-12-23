<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            ['name' => 'Super Admin', 'slug' => 'super-admin', 'description' => 'Full platform administration and simulation control'],
            ['name' => 'Infrastructure Engineer', 'slug' => 'infra-engineer', 'description' => 'Manage servers, virtualization, storage, and terminal'],
            ['name' => 'Network Engineer', 'slug' => 'network-engineer', 'description' => 'Manage MikroTik routers, OLT/ONU, and network monitoring'],
            ['name' => 'Viewer', 'slug' => 'viewer', 'description' => 'Read-only access to dashboards, metrics, and logs'],
        ];

        foreach ($roles as $r) {
            Role::updateOrCreate(['slug' => $r['slug']], $r);
        }

        $permissions = [
            ['name' => 'View Dashboard', 'slug' => 'dashboard.view', 'module' => 'dashboard'],
            ['name' => 'Manage Physical Servers', 'slug' => 'servers.manage', 'module' => 'infrastructure'],
            ['name' => 'Manage Proxmox', 'slug' => 'proxmox.manage', 'module' => 'virtualization'],
            ['name' => 'Manage MikroTik', 'slug' => 'mikrotik.manage', 'module' => 'network'],
            ['name' => 'Manage OLT & ONU', 'slug' => 'olt.manage', 'module' => 'optical'],
            ['name' => 'Manage SFTP', 'slug' => 'sftp.manage', 'module' => 'storage'],
            ['name' => 'Manage NAS', 'slug' => 'nas.manage', 'module' => 'storage'],
            ['name' => 'Manage Teleport', 'slug' => 'teleport.manage', 'module' => 'access'],
            ['name' => 'Use Browser Terminal', 'slug' => 'terminal.execute', 'module' => 'access'],
            ['name' => 'Manage Monitoring & Alerts', 'slug' => 'monitoring.manage', 'module' => 'monitoring'],
            ['name' => 'Manage System & Users', 'slug' => 'system.manage', 'module' => 'system'],
        ];

        foreach ($permissions as $p) {
            Permission::updateOrCreate(['slug' => $p['slug']], $p);
        }

        $allIds = Permission::pluck('id')->all();
        Role::where('slug', 'super-admin')->first()?->permissions()->sync($allIds);
        Role::where('slug', 'infra-engineer')->first()?->permissions()->sync(
            Permission::whereIn('slug', ['dashboard.view', 'servers.manage', 'proxmox.manage', 'sftp.manage', 'nas.manage', 'teleport.manage', 'terminal.execute', 'monitoring.manage'])->pluck('id')->all()
        );
        Role::where('slug', 'network-engineer')->first()?->permissions()->sync(
            Permission::whereIn('slug', ['dashboard.view', 'mikrotik.manage', 'olt.manage', 'terminal.execute', 'monitoring.manage'])->pluck('id')->all()
        );
        Role::where('slug', 'viewer')->first()?->permissions()->sync(
            Permission::whereIn('slug', ['dashboard.view'])->pluck('id')->all()
        );
    }
}
