<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MikrotikPppoeSession extends Model
{
    protected $fillable = ['mikrotik_router_id', 'username', 'service', 'caller_id', 'ip_address', 'profile', 'status', 'uptime_seconds', 'rx_mbps', 'tx_mbps'];

    public function router(): BelongsTo
    {
        return $this->belongsTo(MikrotikRouter::class, 'mikrotik_router_id');
    }
}
