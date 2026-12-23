<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class DataCenter extends Model
{
    use SoftDeletes;

    protected $table = 'datacenters';

    protected $fillable = [
        'name', 'code', 'location', 'tier', 'status',
        'power_capacity_kw', 'power_usage_kw', 'temperature_c', 'humidity_percent', 'notes',
    ];

    public function racks(): HasMany
    {
        return $this->hasMany(Rack::class, 'datacenter_id');
    }

    public function physicalServers(): HasMany
    {
        return $this->hasMany(PhysicalServer::class, 'datacenter_id');
    }
}
