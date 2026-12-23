<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProxmoxStorage extends Model
{
    protected $table = 'proxmox_storage';

    protected $fillable = ['proxmox_node_id', 'name', 'type', 'content_types', 'total_gb', 'used_gb', 'status'];

    public function node(): BelongsTo
    {
        return $this->belongsTo(ProxmoxNode::class, 'proxmox_node_id');
    }
}
