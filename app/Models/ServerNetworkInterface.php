<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServerNetworkInterface extends Model
{
    protected $fillable = ['physical_server_id', 'name', 'mac_address', 'ip_address', 'speed_mbps', 'link_status', 'rx_bytes', 'tx_bytes'];

    public function server(): BelongsTo
    {
        return $this->belongsTo(PhysicalServer::class, 'physical_server_id');
    }
}
