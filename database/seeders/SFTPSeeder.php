<?php

namespace Database\Seeders;

use App\Models\SftpServer;
use Illuminate\Database\Seeder;

class SFTPSeeder extends Seeder
{
    public function run(): void
    {
        $server = SftpServer::updateOrCreate(
            ['name' => 'sftpgo-local-01'],
            ['host' => '127.0.0.1', 'port' => 2022, 'api_url' => 'http://127.0.0.1:8090', 'status' => 'online', 'active_connections' => 1, 'quota_total_mb' => 51200, 'quota_used_mb' => 128]
        );

        if ($server->users()->count() === 0) {
            $server->users()->createMany([
                ['username' => 'infra_sftp', 'home_directory' => '/srv/sftpgo/data/infra_sftp', 'permissions' => 'list,download,upload,delete,rename', 'quota_mb' => 10240, 'used_mb' => 64, 'is_active' => true],
                ['username' => 'backup_ro', 'home_directory' => '/srv/sftpgo/data/backups', 'permissions' => 'list,download', 'quota_mb' => 20480, 'used_mb' => 64, 'is_active' => true],
            ]);
            $server->directories()->createMany([
                ['path' => '/backups/mikrotik', 'owner_username' => 'infra_sftp', 'permissions' => '0755'],
                ['path' => '/backups/olt-configs', 'owner_username' => 'infra_sftp', 'permissions' => '0755'],
            ]);
            $server->transfers()->create([
                'username' => 'infra_sftp', 'direction' => 'upload', 'file_path' => '/backups/mikrotik/core-gw-jkt-01.rsc', 'file_size_bytes' => 24576, 'status' => 'completed', 'client_ip' => '127.0.0.1',
            ]);
        }
    }
}
