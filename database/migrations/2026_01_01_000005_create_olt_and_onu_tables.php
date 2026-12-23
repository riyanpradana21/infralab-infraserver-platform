<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('olts', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('vendor'); // Huawei, ZTE, FiberHome, VSOL
            $table->string('model');
            $table->string('management_ip');
            $table->string('firmware_version')->default('V800R022C00');
            $table->string('status')->default('online')->index();
            $table->decimal('temperature_c', 5, 2)->default(38.5);
            $table->unsignedBigInteger('uptime_seconds')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('olt_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('olt_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('slot_number');
            $table->string('board_type')->default('GPFD');
            $table->string('status')->default('normal');
            $table->decimal('temperature_c', 5, 2)->default(39.0);
            $table->timestamps();
        });

        Schema::create('olt_pon_ports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('olt_id')->constrained()->cascadeOnDelete();
            $table->foreignId('olt_slot_id')->constrained()->cascadeOnDelete();
            $table->string('port_name'); // e.g. 0/1/0
            $table->string('technology')->default('GPON');
            $table->string('status')->default('up')->index();
            $table->decimal('tx_power_dbm', 5, 2)->default(3.20);
            $table->decimal('utilization_percent', 5, 2)->default(28.0);
            $table->unsignedInteger('max_onus')->default(128);
            $table->timestamps();
        });

        Schema::create('onus', function (Blueprint $table) {
            $table->id();
            $table->foreignId('olt_id')->constrained()->cascadeOnDelete();
            $table->foreignId('olt_pon_port_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('onu_index');
            $table->string('serial_number')->unique();
            $table->string('customer_name')->nullable();
            $table->string('model')->default('HG8245H5');
            $table->string('status')->default('online')->index(); // online, offline, los, disabled
            $table->decimal('rx_power_dbm', 5, 2)->default(-18.50);
            $table->decimal('tx_power_dbm', 5, 2)->default(2.10);
            $table->string('signal_quality')->default('good'); // good, warning, critical, los
            $table->unsignedInteger('distance_m')->default(850);
            $table->unsignedBigInteger('uptime_seconds')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('onu_metrics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('onu_id')->constrained()->cascadeOnDelete();
            $table->decimal('rx_power_dbm', 5, 2);
            $table->decimal('tx_power_dbm', 5, 2);
            $table->decimal('temperature_c', 5, 2)->default(42.0);
            $table->timestamp('recorded_at')->index();
            $table->timestamps();
        });

        Schema::create('olt_alarms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('olt_id')->constrained()->cascadeOnDelete();
            $table->foreignId('onu_id')->nullable()->constrained()->nullOnDelete();
            $table->string('alarm_code');
            $table->string('severity')->default('major')->index(); // critical, major, minor, warning
            $table->string('message');
            $table->boolean('is_resolved')->default(false)->index();
            $table->timestamp('occurred_at');
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('olt_alarms');
        Schema::dropIfExists('onu_metrics');
        Schema::dropIfExists('onus');
        Schema::dropIfExists('olt_pon_ports');
        Schema::dropIfExists('olt_slots');
        Schema::dropIfExists('olts');
    }
};
