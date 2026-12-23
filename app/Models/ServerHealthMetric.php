<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServerHealthMetric extends Model
{
    protected $fillable = ['physical_server_id', 'cpu_percent', 'memory_percent', 'temperature_c', 'power_watts', 'network_rx_mbps', 'network_tx_mbps', 'recorded_at'];

    protected function casts(): array
    {
        return ['recorded_at' => 'datetime'];
    }

    public function server(): BelongsTo
    {
        return $this->belongsTo(PhysicalServer::class, 'physical_server_id');
    }
}
