<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SimulationService extends Model
{
    protected $fillable = [
        'service_key', 'name', 'category', 'status', 'version',
        'endpoint', 'port', 'is_enabled', 'is_real_adapter',
        'started_at', 'uptime_seconds', 'cpu_percent', 'memory_mb',
        'last_heartbeat_at', 'last_error', 'config',
    ];

    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'is_real_adapter' => 'boolean',
            'started_at' => 'datetime',
            'last_heartbeat_at' => 'datetime',
            'config' => 'array',
        ];
    }

    public function events(): HasMany
    {
        return $this->hasMany(SimulationServiceEvent::class);
    }

    public function healthChecks(): HasMany
    {
        return $this->hasMany(ServiceHealthCheck::class);
    }
}
