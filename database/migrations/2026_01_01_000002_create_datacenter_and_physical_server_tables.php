<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('datacenters', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code')->unique();
            $table->string('location');
            $table->string('tier')->default('Tier III');
            $table->string('status')->default('online')->index();
            $table->decimal('power_capacity_kw', 8, 2)->default(120);
            $table->decimal('power_usage_kw', 8, 2)->default(45);
            $table->decimal('temperature_c', 5, 2)->default(21.5);
            $table->decimal('humidity_percent', 5, 2)->default(45.0);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('racks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('datacenter_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('code')->unique();
            $table->unsignedInteger('total_units')->default(42);
            $table->unsignedInteger('used_units')->default(0);
            $table->decimal('power_limit_kw', 8, 2)->default(12.0);
            $table->decimal('power_draw_kw', 8, 2)->default(4.2);
            $table->string('status')->default('active')->index();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('rack_devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rack_id')->constrained()->cascadeOnDelete();
            $table->string('device_type')->index();
            $table->unsignedBigInteger('device_id')->nullable();
            $table->string('label');
            $table->unsignedInteger('u_start')->default(1);
            $table->unsignedInteger('u_height')->default(2);
            $table->string('status')->default('online');
            $table->timestamps();
        });

        Schema::create('physical_servers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('datacenter_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('rack_id')->nullable()->constrained()->nullOnDelete();
            $table->string('hostname')->unique();
            $table->string('manufacturer'); // Dell PowerEdge, HPE ProLiant, Lenovo ThinkSystem
            $table->string('model');
            $table->string('serial_number')->unique();
            $table->string('management_ip')->nullable();
            $table->string('os_name')->default('Ubuntu 24.04.1 LTS');
            $table->string('status')->default('online')->index();
            $table->string('health_status')->default('healthy')->index();
            $table->decimal('cpu_usage_percent', 5, 2)->default(18.5);
            $table->unsignedInteger('ram_total_gb')->default(256);
            $table->unsignedInteger('ram_used_gb')->default(96);
            $table->decimal('temperature_c', 5, 2)->default(42.0);
            $table->string('fan_status')->default('optimal');
            $table->string('psu_status')->default('redundant_ok');
            $table->string('raid_status')->default('RAID10 Optimal');
            $table->unsignedBigInteger('uptime_seconds')->default(0);
            $table->boolean('agent_running')->default(true);
            $table->json('logs')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('server_cpus', function (Blueprint $table) {
            $table->id();
            $table->foreignId('physical_server_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('socket_number')->default(0);
            $table->string('model');
            $table->unsignedInteger('cores')->default(32);
            $table->unsignedInteger('threads')->default(64);
            $table->decimal('clock_ghz', 4, 2)->default(2.60);
            $table->decimal('temperature_c', 5, 2)->default(44.0);
            $table->decimal('utilization_percent', 5, 2)->default(20.0);
            $table->timestamps();
        });

        Schema::create('server_memory_modules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('physical_server_id')->constrained()->cascadeOnDelete();
            $table->string('slot');
            $table->unsignedInteger('capacity_gb')->default(32);
            $table->string('type')->default('DDR5 ECC');
            $table->unsignedInteger('speed_mhz')->default(4800);
            $table->string('status')->default('ok');
            $table->timestamps();
        });

        Schema::create('server_disks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('physical_server_id')->constrained()->cascadeOnDelete();
            $table->string('device_name');
            $table->string('model');
            $table->string('interface_type')->default('NVMe');
            $table->unsignedInteger('capacity_gb')->default(1920);
            $table->decimal('used_percent', 5, 2)->default(35.0);
            $table->decimal('temperature_c', 5, 2)->default(36.0);
            $table->string('smart_status')->default('PASSED');
            $table->timestamps();
        });

        Schema::create('server_network_interfaces', function (Blueprint $table) {
            $table->id();
            $table->foreignId('physical_server_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('mac_address');
            $table->string('ip_address')->nullable();
            $table->unsignedInteger('speed_mbps')->default(10000);
            $table->string('link_status')->default('up');
            $table->unsignedBigInteger('rx_bytes')->default(0);
            $table->unsignedBigInteger('tx_bytes')->default(0);
            $table->timestamps();
        });

        Schema::create('server_health_metrics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('physical_server_id')->constrained()->cascadeOnDelete();
            $table->decimal('cpu_percent', 5, 2);
            $table->decimal('memory_percent', 5, 2);
            $table->decimal('temperature_c', 5, 2);
            $table->decimal('power_watts', 7, 2)->default(320);
            $table->decimal('network_rx_mbps', 8, 2)->default(0);
            $table->decimal('network_tx_mbps', 8, 2)->default(0);
            $table->timestamp('recorded_at')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('server_health_metrics');
        Schema::dropIfExists('server_network_interfaces');
        Schema::dropIfExists('server_disks');
        Schema::dropIfExists('server_memory_modules');
        Schema::dropIfExists('server_cpus');
        Schema::dropIfExists('physical_servers');
        Schema::dropIfExists('rack_devices');
        Schema::dropIfExists('racks');
        Schema::dropIfExists('datacenters');
    }
};
