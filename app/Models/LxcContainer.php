<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class LxcContainer extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'proxmox_node_id', 'ctid', 'hostname', 'template', 'status',
        'cpu_cores', 'cpu_usage_percent', 'memory_mb', 'memory_used_mb',
        'disk_gb', 'network_bridge', 'ip_address', 'uptime_seconds',
    ];

    public function node(): BelongsTo
    {
        return $this->belongsTo(ProxmoxNode::class, 'proxmox_node_id');
    }
}
