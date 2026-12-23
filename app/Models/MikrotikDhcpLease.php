<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MikrotikDhcpLease extends Model
{
    protected $fillable = ['mikrotik_router_id', 'server_name', 'ip_address', 'mac_address', 'host_name', 'status', 'expires_after'];

    public function router(): BelongsTo
    {
        return $this->belongsTo(MikrotikRouter::class, 'mikrotik_router_id');
    }
}
