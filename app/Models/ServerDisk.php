<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServerDisk extends Model
{
    protected $fillable = ['physical_server_id', 'device_name', 'model', 'interface_type', 'capacity_gb', 'used_percent', 'temperature_c', 'smart_status'];

    public function server(): BelongsTo
    {
        return $this->belongsTo(PhysicalServer::class, 'physical_server_id');
    }
}
