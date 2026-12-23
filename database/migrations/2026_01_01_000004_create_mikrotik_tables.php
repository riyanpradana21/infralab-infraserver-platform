<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('mikrotik_routers', function (Blueprint $table) {
            $table->id();
            $table->string('identity')->unique();
            $table->string('model')->default('CCR2116-12G-4S+');
            $table->string('routeros_version')->default('7.16.2');
            $table->string('management_ip')->nullable();
            $table->string('status')->default('online')->index();
            $table->decimal('cpu_usage_percent', 5, 2)->default(14.0);
            $table->unsignedInteger('ram_total_mb')->default(16384);
            $table->unsignedInteger('ram_used_mb')->default(2048);
            $table->unsignedBigInteger('uptime_seconds')->default(0);
            $table->json('routing_table')->nullable();
            $table->json('logs')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('mikrotik_interfaces', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mikrotik_router_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('type')->default('ether');
            $table->string('mac_address');
            $table->boolean('enabled')->default(true);
            $table->boolean('running')->default(true);
            $table->unsignedInteger('mtu')->default(1500);
            $table->decimal('rx_mbps', 10, 2)->default(0);
            $table->decimal('tx_mbps', 10, 2)->default(0);
            $table->unsignedBigInteger('rx_bytes')->default(0);
            $table->unsignedBigInteger('tx_bytes')->default(0);
            $table->timestamps();
        });

        Schema::create('mikrotik_ip_addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mikrotik_router_id')->constrained()->cascadeOnDelete();
            $table->foreignId('mikrotik_interface_id')->nullable()->constrained()->nullOnDelete();
            $table->string('address'); // CIDR e.g. 10.10.0.1/24
            $table->string('network');
            $table->string('interface_name');
            $table->boolean('disabled')->default(false);
            $table->string('comment')->nullable();
            $table->timestamps();
        });

        Schema::create('mikrotik_firewall_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mikrotik_router_id')->constrained()->cascadeOnDelete();
            $table->string('rule_type')->default('filter'); // filter, nat
            $table->string('chain'); // input, forward, output, srcnat, dstnat
            $table->string('action'); // accept, drop, masquerade, dst-nat
            $table->string('protocol')->nullable();
            $table->string('src_address')->nullable();
            $table->string('dst_address')->nullable();
            $table->string('dst_port')->nullable();
            $table->boolean('disabled')->default(false);
            $table->unsignedBigInteger('packets')->default(0);
            $table->string('comment')->nullable();
            $table->timestamps();
        });

        Schema::create('mikrotik_dhcp_leases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mikrotik_router_id')->constrained()->cascadeOnDelete();
            $table->string('server_name')->default('dhcp-lan');
            $table->string('ip_address');
            $table->string('mac_address');
            $table->string('host_name')->nullable();
            $table->string('status')->default('bound');
            $table->string('expires_after')->default('23h59m');
            $table->timestamps();
        });

        Schema::create('mikrotik_pppoe_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mikrotik_router_id')->constrained()->cascadeOnDelete();
            $table->string('username');
            $table->string('service')->default('pppoe-isp');
            $table->string('caller_id')->nullable();
            $table->string('ip_address');
            $table->string('profile')->default('100M-Fiber');
            $table->string('status')->default('active');
            $table->unsignedBigInteger('uptime_seconds')->default(0);
            $table->decimal('rx_mbps', 8, 2)->default(0);
            $table->decimal('tx_mbps', 8, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('mikrotik_metrics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mikrotik_router_id')->constrained()->cascadeOnDelete();
            $table->decimal('cpu_percent', 5, 2);
            $table->decimal('memory_percent', 5, 2);
            $table->decimal('rx_mbps', 10, 2);
            $table->decimal('tx_mbps', 10, 2);
            $table->unsignedInteger('active_pppoe')->default(0);
            $table->timestamp('recorded_at')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mikrotik_metrics');
        Schema::dropIfExists('mikrotik_pppoe_sessions');
        Schema::dropIfExists('mikrotik_dhcp_leases');
        Schema::dropIfExists('mikrotik_firewall_rules');
        Schema::dropIfExists('mikrotik_ip_addresses');
        Schema::dropIfExists('mikrotik_interfaces');
        Schema::dropIfExists('mikrotik_routers');
    }
};
