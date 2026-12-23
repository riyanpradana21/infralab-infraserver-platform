<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class NasDevice extends Model
{
    protected $fillable = ['name', 'model', 'ip_address', 'api_url', 'status', 'health_status', 'temperature_c', 'uptime_seconds'];

    public function storagePools(): HasMany
    {
        return $this->hasMany(NasStoragePool::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(NasUser::class);
    }

    public function fileActivities(): HasMany
    {
        return $this->hasMany(NasFileActivity::class);
    }
}
