<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class NasStoragePool extends Model
{
    protected $fillable = ['nas_device_id', 'name', 'raid_type', 'total_gb', 'used_gb', 'status'];

    public function nasDevice(): BelongsTo
    {
        return $this->belongsTo(NasDevice::class);
    }

    public function volumes(): HasMany
    {
        return $this->hasMany(NasVolume::class);
    }
}
