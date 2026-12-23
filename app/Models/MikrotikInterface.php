<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MikrotikInterface extends Model
{
    protected $fillable = ['mikrotik_router_id', 'name', 'type', 'mac_address', 'enabled', 'running', 'mtu', 'rx_mbps', 'tx_mbps', 'rx_bytes', 'tx_bytes'];

    protected function casts(): array
    {
        return ['enabled' => 'boolean', 'running' => 'boolean'];
    }

    public function router(): BelongsTo
    {
        return $this->belongsTo(MikrotikRouter::class, 'mikrotik_router_id');
    }
}
