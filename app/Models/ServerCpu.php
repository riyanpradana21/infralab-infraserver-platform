<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServerCpu extends Model
{
    protected $fillable = ['physical_server_id', 'socket_number', 'model', 'cores', 'threads', 'clock_ghz', 'temperature_c', 'utilization_percent'];

    public function server(): BelongsTo
    {
        return $this->belongsTo(PhysicalServer::class, 'physical_server_id');
    }
}
