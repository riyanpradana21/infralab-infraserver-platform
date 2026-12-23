<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServerMemoryModule extends Model
{
    protected $fillable = ['physical_server_id', 'slot', 'capacity_gb', 'type', 'speed_mhz', 'status'];

    public function server(): BelongsTo
    {
        return $this->belongsTo(PhysicalServer::class, 'physical_server_id');
    }
}
