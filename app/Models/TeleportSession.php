<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TeleportSession extends Model
{
    protected $fillable = ['session_uuid', 'teleport_node_id', 'user_id', 'teleport_user', 'role_name', 'status', 'access_reason', 'started_at', 'ended_at'];

    protected function casts(): array
    {
        return ['started_at' => 'datetime', 'ended_at' => 'datetime'];
    }

    public function node(): BelongsTo
    {
        return $this->belongsTo(TeleportNode::class, 'teleport_node_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
