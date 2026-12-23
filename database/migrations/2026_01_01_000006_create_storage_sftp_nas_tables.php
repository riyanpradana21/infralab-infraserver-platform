<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('sftp_servers', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('host')->default('127.0.0.1');
            $table->unsignedInteger('port')->default(2022);
            $table->string('api_url')->default('http://127.0.0.1:8090');
            $table->string('status')->default('online')->index();
            $table->unsignedInteger('active_connections')->default(0);
            $table->unsignedBigInteger('quota_total_mb')->default(51200);
            $table->unsignedBigInteger('quota_used_mb')->default(0);
            $table->timestamps();
        });

        Schema::create('sftp_users', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sftp_server_id')->constrained()->cascadeOnDelete();
            $table->string('username')->unique();
            $table->string('home_directory')->default('/srv/sftpgo/data');
            $table->string('permissions')->default('list,download,upload,delete,rename');
            $table->unsignedBigInteger('quota_mb')->default(5120);
            $table->unsignedBigInteger('used_mb')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('sftp_directories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sftp_server_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->string('owner_username');
            $table->string('permissions')->default('0755');
            $table->timestamps();
        });

        Schema::create('sftp_transfers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sftp_server_id')->constrained()->cascadeOnDelete();
            $table->string('username');
            $table->string('direction'); // upload, download, delete, rename
            $table->string('file_path');
            $table->unsignedBigInteger('file_size_bytes')->default(0);
            $table->string('status')->default('completed');
            $table->string('client_ip', 45)->nullable();
            $table->timestamps();
        });

        Schema::create('nas_devices', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('model')->default('Synology RS2423+ Sim');
            $table->string('ip_address')->default('127.0.0.1');
            $table->string('api_url')->default('http://127.0.0.1:8091');
            $table->string('status')->default('online')->index();
            $table->string('health_status')->default('healthy');
            $table->decimal('temperature_c', 5, 2)->default(35.0);
            $table->unsignedBigInteger('uptime_seconds')->default(0);
            $table->timestamps();
        });

        Schema::create('nas_storage_pools', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nas_device_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('raid_type')->default('RAID5');
            $table->unsignedBigInteger('total_gb')->default(16000);
            $table->unsignedBigInteger('used_gb')->default(4200);
            $table->string('status')->default('healthy')->index();
            $table->timestamps();
        });

        Schema::create('nas_volumes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nas_storage_pool_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('filesystem')->default('btrfs');
            $table->unsignedBigInteger('capacity_gb')->default(8000);
            $table->unsignedBigInteger('used_gb')->default(2100);
            $table->string('status')->default('online');
            $table->timestamps();
        });

        Schema::create('nas_shared_folders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nas_volume_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('relative_path');
            $table->unsignedBigInteger('quota_gb')->default(1000);
            $table->string('access_mode')->default('read_write');
            $table->boolean('is_encrypted')->default(false);
            $table->timestamps();
        });

        Schema::create('nas_users', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nas_device_id')->constrained()->cascadeOnDelete();
            $table->string('username');
            $table->string('role')->default('user');
            $table->unsignedBigInteger('quota_gb')->default(500);
            $table->boolean('is_active')->default(true);
            $table->json('folder_permissions')->nullable();
            $table->timestamps();
        });

        Schema::create('nas_file_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nas_device_id')->constrained()->cascadeOnDelete();
            $table->string('username');
            $table->string('action'); // upload, download, rename, delete, mkdir
            $table->string('file_path');
            $table->unsignedBigInteger('file_size_bytes')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nas_file_activities');
        Schema::dropIfExists('nas_users');
        Schema::dropIfExists('nas_shared_folders');
        Schema::dropIfExists('nas_volumes');
        Schema::dropIfExists('nas_storage_pools');
        Schema::dropIfExists('nas_devices');
        Schema::dropIfExists('sftp_transfers');
        Schema::dropIfExists('sftp_directories');
        Schema::dropIfExists('sftp_users');
        Schema::dropIfExists('sftp_servers');
    }
};
