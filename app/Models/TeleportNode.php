<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TeleportNode extends Model
{
    protected $fillable = ['hostname', 'cluster_name', 'node_type', 'ip_address', 'status', 'labels', 'last_heartbeat_at'];

    protected function casts(): array
    {
        return ['labels' => 'array', 'last_heartbeat_at' => 'datetime'];
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(TeleportSession::class);
    }
}
