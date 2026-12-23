<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Rack extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'datacenter_id', 'name', 'code', 'total_units', 'used_units',
        'power_limit_kw', 'power_draw_kw', 'status',
    ];

    public function datacenter(): BelongsTo
    {
        return $this->belongsTo(DataCenter::class, 'datacenter_id');
    }

    public function devices(): HasMany
    {
        return $this->hasMany(RackDevice::class);
    }

    public function physicalServers(): HasMany
    {
        return $this->hasMany(PhysicalServer::class);
    }
}
