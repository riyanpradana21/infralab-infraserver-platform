<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProxmoxNode extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'proxmox_cluster_id', 'physical_server_id', 'name', 'ip_address',
        'pve_version', 'status', 'cpu_cores', 'cpu_usage_percent',
        'memory_total_gb', 'memory_used_gb', 'uptime_seconds', 'bridges',
    ];

    protected function casts(): array
    {
        return ['bridges' => 'array'];
    }

    public function cluster(): BelongsTo
    {
        return $this->belongsTo(ProxmoxCluster::class, 'proxmox_cluster_id');
    }

    public function physicalServer(): BelongsTo
    {
        return $this->belongsTo(PhysicalServer::class);
    }

    public function storages(): HasMany
    {
        return $this->hasMany(ProxmoxStorage::class);
    }

    public function virtualMachines(): HasMany
    {
        return $this->hasMany(VirtualMachine::class);
    }

    public function lxcContainers(): HasMany
    {
        return $this->hasMany(LxcContainer::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(ProxmoxTask::class);
    }
}
