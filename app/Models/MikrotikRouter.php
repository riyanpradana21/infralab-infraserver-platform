<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class MikrotikRouter extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'identity', 'model', 'routeros_version', 'management_ip', 'status',
        'cpu_usage_percent', 'ram_total_mb', 'ram_used_mb', 'uptime_seconds',
        'routing_table', 'logs',
    ];

    protected function casts(): array
    {
        return ['routing_table' => 'array', 'logs' => 'array'];
    }

    public function interfaces(): HasMany
    {
        return $this->hasMany(MikrotikInterface::class);
    }

    public function ipAddresses(): HasMany
    {
        return $this->hasMany(MikrotikIpAddress::class);
    }

    public function firewallRules(): HasMany
    {
        return $this->hasMany(MikrotikFirewallRule::class);
    }

    public function dhcpLeases(): HasMany
    {
        return $this->hasMany(MikrotikDhcpLease::class);
    }

    public function pppoeSessions(): HasMany
    {
        return $this->hasMany(MikrotikPppoeSession::class);
    }

    public function metrics(): HasMany
    {
        return $this->hasMany(MikrotikMetric::class);
    }
}
