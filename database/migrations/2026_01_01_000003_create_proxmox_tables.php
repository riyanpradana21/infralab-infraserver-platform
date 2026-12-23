<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('proxmox_clusters', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('quorum_status')->default('quorate');
            $table->string('version')->default('8.3.2');
            $table->string('status')->default('online')->index();
            $table->unsignedInteger('expected_votes')->default(3);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('proxmox_nodes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proxmox_cluster_id')->constrained()->cascadeOnDelete();
            $table->foreignId('physical_server_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name')->unique();
            $table->string('ip_address');
            $table->string('pve_version')->default('pve-manager/8.3.2');
            $table->string('status')->default('online')->index();
            $table->unsignedInteger('cpu_cores')->default(32);
            $table->decimal('cpu_usage_percent', 5, 2)->default(24.0);
            $table->unsignedInteger('memory_total_gb')->default(256);
            $table->unsignedInteger('memory_used_gb')->default(112);
            $table->unsignedBigInteger('uptime_seconds')->default(0);
            $table->json('bridges')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('proxmox_storage', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proxmox_node_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('type')->default('lvmthin'); // lvmthin, zfspool, dir, nfs
            $table->string('content_types')->default('images,rootdir,vztmpl');
            $table->unsignedBigInteger('total_gb')->default(4000);
            $table->unsignedBigInteger('used_gb')->default(1250);
            $table->string('status')->default('active');
            $table->timestamps();
        });

        Schema::create('virtual_machines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proxmox_node_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('vmid')->unique();
            $table->string('name');
            $table->string('status')->default('running')->index();
            $table->unsignedInteger('cpu_cores')->default(4);
            $table->decimal('cpu_usage_percent', 5, 2)->default(12.5);
            $table->unsignedInteger('memory_mb')->default(8192);
            $table->unsignedInteger('memory_used_mb')->default(3400);
            $table->unsignedInteger('disk_gb')->default(80);
            $table->string('network_bridge')->default('vmbr0');
            $table->string('ip_address')->nullable();
            $table->string('os_type')->default('Linux 6.x');
            $table->unsignedBigInteger('uptime_seconds')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('lxc_containers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proxmox_node_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('ctid')->unique();
            $table->string('hostname');
            $table->string('template')->default('ubuntu-24.04-standard');
            $table->string('status')->default('running')->index();
            $table->unsignedInteger('cpu_cores')->default(2);
            $table->decimal('cpu_usage_percent', 5, 2)->default(5.2);
            $table->unsignedInteger('memory_mb')->default(2048);
            $table->unsignedInteger('memory_used_mb')->default(640);
            $table->unsignedInteger('disk_gb')->default(20);
            $table->string('network_bridge')->default('vmbr0');
            $table->string('ip_address')->nullable();
            $table->unsignedBigInteger('uptime_seconds')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('vm_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('virtual_machine_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('description')->nullable();
            $table->boolean('include_ram')->default(false);
            $table->unsignedInteger('size_mb')->default(512);
            $table->timestamps();
        });

        Schema::create('proxmox_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proxmox_node_id')->constrained()->cascadeOnDelete();
            $table->string('upid')->unique();
            $table->string('task_type');
            $table->string('target_name')->nullable();
            $table->string('user')->default('root@pam');
            $table->string('status')->default('OK')->index();
            $table->text('log_output')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('proxmox_tasks');
        Schema::dropIfExists('vm_snapshots');
        Schema::dropIfExists('lxc_containers');
        Schema::dropIfExists('virtual_machines');
        Schema::dropIfExists('proxmox_storage');
        Schema::dropIfExists('proxmox_nodes');
        Schema::dropIfExists('proxmox_clusters');
    }
};
