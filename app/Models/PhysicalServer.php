<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class PhysicalServer extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'datacenter_id', 'rack_id', 'hostname', 'manufacturer', 'model',
        'serial_number', 'management_ip', 'os_name', 'status', 'health_status',
        'cpu_usage_percent', 'ram_total_gb', 'ram_used_gb', 'temperature_c',
        'fan_status', 'psu_status', 'raid_status', 'uptime_seconds',
        'agent_running', 'logs',
    ];

    protected function casts(): array
    {
        return [
            'agent_running' => 'boolean',
            'logs' => 'array',
        ];
    }

    public function datacenter(): BelongsTo
    {
        return $this->belongsTo(DataCenter::class, 'datacenter_id');
    }

    public function rack(): BelongsTo
    {
        return $this->belongsTo(Rack::class);
    }

    public function cpus(): HasMany
    {
        return $this->hasMany(ServerCpu::class);
    }

    public function memoryModules(): HasMany
    {
        return $this->hasMany(ServerMemoryModule::class);
    }

    public function disks(): HasMany
    {
        return $this->hasMany(ServerDisk::class);
    }

    public function networkInterfaces(): HasMany
    {
        return $this->hasMany(ServerNetworkInterface::class);
    }

    public function healthMetrics(): HasMany
    {
        return $this->hasMany(ServerHealthMetric::class);
    }
}
