<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class VirtualMachine extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'proxmox_node_id', 'vmid', 'name', 'status', 'cpu_cores',
        'cpu_usage_percent', 'memory_mb', 'memory_used_mb', 'disk_gb',
        'network_bridge', 'ip_address', 'os_type', 'uptime_seconds',
    ];

    public function node(): BelongsTo
    {
        return $this->belongsTo(ProxmoxNode::class, 'proxmox_node_id');
    }

    public function snapshots(): HasMany
    {
        return $this->hasMany(VmSnapshot::class);
    }
}
