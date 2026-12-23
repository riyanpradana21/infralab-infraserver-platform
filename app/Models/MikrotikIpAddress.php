<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MikrotikIpAddress extends Model
{
    protected $fillable = ['mikrotik_router_id', 'mikrotik_interface_id', 'address', 'network', 'interface_name', 'disabled', 'comment'];

    protected function casts(): array
    {
        return ['disabled' => 'boolean'];
    }

    public function router(): BelongsTo
    {
        return $this->belongsTo(MikrotikRouter::class, 'mikrotik_router_id');
    }
}
