<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('teleport_nodes', function (Blueprint $table) {
            $table->id();
            $table->string('hostname')->unique();
            $table->string('cluster_name')->default('sim-teleport.local');
            $table->string('node_type')->default('ssh'); // ssh, kube, db, app
            $table->string('ip_address');
            $table->string('status')->default('online')->index();
            $table->json('labels')->nullable();
            $table->timestamp('last_heartbeat_at')->nullable();
            $table->timestamps();
        });

        Schema::create('teleport_roles', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('max_session_ttl')->default('8h');
            $table->json('allowed_logins')->nullable();
            $table->json('node_labels')->nullable();
            $table->boolean('require_session_mfa')->default(false);
            $table->timestamps();
        });

        Schema::create('teleport_sessions', function (Blueprint $table) {
            $table->id();
            $table->uuid('session_uuid')->unique();
            $table->foreignId('teleport_node_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('teleport_user');
            $table->string('role_name');
            $table->string('status')->default('active')->index(); // pending_approval, active, closed
            $table->string('access_reason')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->timestamps();
        });

        Schema::create('terminal_sessions', function (Blueprint $table) {
            $table->id();
            $table->uuid('session_uuid')->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('target_type')->index(); // linux, proxmox, mikrotik, olt, nas
            $table->unsignedBigInteger('target_id')->nullable();
            $table->string('target_name');
            $table->string('current_directory')->default('/root');
            $table->string('status')->default('active')->index(); // active, closed, timed_out
            $table->timestamp('last_activity_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('terminal_commands', function (Blueprint $table) {
            $table->id();
            $table->foreignId('terminal_session_id')->constrained()->cascadeOnDelete();
            $table->string('command');
            $table->longText('output')->nullable();
            $table->integer('exit_code')->default(0);
            $table->timestamps();
        });

        Schema::create('monitoring_metrics', function (Blueprint $table) {
            $table->id();
            $table->string('source_type')->index(); // physical_server, proxmox_node, mikrotik, olt, nas
            $table->unsignedBigInteger('source_id');
            $table->string('source_name');
            $table->string('metric_name')->index(); // cpu_percent, ram_percent, rx_mbps, tx_mbps, disk_percent
            $table->decimal('metric_value', 12, 2);
            $table->string('unit')->default('%');
            $table->timestamp('recorded_at')->index();
            $table->timestamps();
        });

        Schema::create('monitoring_alerts', function (Blueprint $table) {
            $table->id();
            $table->string('source_type')->index();
            $table->unsignedBigInteger('source_id')->nullable();
            $table->string('source_name');
            $table->string('severity')->default('warning')->index(); // info, warning, critical
            $table->string('title');
            $table->text('message');
            $table->string('status')->default('active')->index(); // active, acknowledged, resolved
            $table->timestamp('triggered_at');
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('monitoring_events', function (Blueprint $table) {
            $table->id();
            $table->string('source_type')->index();
            $table->unsignedBigInteger('source_id')->nullable();
            $table->string('source_name');
            $table->string('event_type')->index();
            $table->string('severity')->default('info');
            $table->string('message');
            $table->json('context')->nullable();
            $table->timestamp('occurred_at')->index();
            $table->timestamps();
        });

        Schema::create('service_health_checks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('simulation_service_id')->constrained()->cascadeOnDelete();
            $table->string('status');
            $table->unsignedInteger('response_time_ms')->default(0);
            $table->text('details')->nullable();
            $table->timestamp('checked_at')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_health_checks');
        Schema::dropIfExists('monitoring_events');
        Schema::dropIfExists('monitoring_alerts');
        Schema::dropIfExists('monitoring_metrics');
        Schema::dropIfExists('terminal_commands');
        Schema::dropIfExists('terminal_sessions');
        Schema::dropIfExists('teleport_sessions');
        Schema::dropIfExists('teleport_roles');
        Schema::dropIfExists('teleport_nodes');
    }
};
