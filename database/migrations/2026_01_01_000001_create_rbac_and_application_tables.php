<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('slug')->unique();
            $table->string('description')->nullable();
            $table->timestamps();
        });

        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('module')->index();
            $table->string('description')->nullable();
            $table->timestamps();
        });

        Schema::create('role_permission', function (Blueprint $table) {
            $table->foreignId('role_id')->constrained()->cascadeOnDelete();
            $table->foreignId('permission_id')->constrained()->cascadeOnDelete();
            $table->primary(['role_id', 'permission_id']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('role_id')->nullable()->after('id')->constrained('roles')->nullOnDelete();
            $table->boolean('is_active')->default(true)->after('password');
            $table->timestamp('last_login_at')->nullable()->after('is_active');
            $table->softDeletes();
        });

        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('module')->index();
            $table->string('action')->index();
            $table->string('subject_type')->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->string('description');
            $table->string('ip_address', 45)->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->index(['subject_type', 'subject_id']);
        });

        Schema::create('simulation_services', function (Blueprint $table) {
            $table->id();
            $table->string('service_key')->unique();
            $table->string('name');
            $table->string('category')->index();
            $table->string('status')->default('STOPPED')->index();
            $table->string('version')->default('1.0.0-sim');
            $table->string('endpoint')->nullable();
            $table->unsignedInteger('port')->nullable();
            $table->boolean('is_enabled')->default(true);
            $table->boolean('is_real_adapter')->default(false);
            $table->timestamp('started_at')->nullable();
            $table->unsignedBigInteger('uptime_seconds')->default(0);
            $table->decimal('cpu_percent', 5, 2)->default(0);
            $table->decimal('memory_mb', 8, 2)->default(0);
            $table->timestamp('last_heartbeat_at')->nullable();
            $table->text('last_error')->nullable();
            $table->json('config')->nullable();
            $table->timestamps();
        });

        Schema::create('simulation_service_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('simulation_service_id')->constrained()->cascadeOnDelete();
            $table->string('event_type')->index();
            $table->string('severity')->default('info');
            $table->string('message');
            $table->json('payload')->nullable();
            $table->timestamps();
        });

        Schema::create('application_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->string('type')->default('string');
            $table->string('group')->default('general')->index();
            $table->boolean('is_encrypted')->default(false);
            $table->string('description')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('application_settings');
        Schema::dropIfExists('simulation_service_events');
        Schema::dropIfExists('simulation_services');
        Schema::dropIfExists('activity_logs');
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('role_id');
            $table->dropColumn(['is_active', 'last_login_at', 'deleted_at']);
        });
        Schema::dropIfExists('role_permission');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('roles');
    }
};
