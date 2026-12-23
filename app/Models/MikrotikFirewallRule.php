<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MikrotikFirewallRule extends Model
{
    protected $fillable = ['mikrotik_router_id', 'rule_type', 'chain', 'action', 'protocol', 'src_address', 'dst_address', 'dst_port', 'disabled', 'packets', 'comment'];

    protected function casts(): array
    {
        return ['disabled' => 'boolean'];
    }

    public function router(): BelongsTo
    {
        return $this->belongsTo(MikrotikRouter::class, 'mikrotik_router_id');
    }
}
