<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MikrotikMetric extends Model
{
    protected $fillable = ['mikrotik_router_id', 'cpu_percent', 'memory_percent', 'rx_mbps', 'tx_mbps', 'active_pppoe', 'recorded_at'];

    protected function casts(): array
    {
        return ['recorded_at' => 'datetime'];
    }

    public function router(): BelongsTo
    {
        return $this->belongsTo(MikrotikRouter::class, 'mikrotik_router_id');
    }
}
