<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class NasVolume extends Model
{
    protected $fillable = ['nas_storage_pool_id', 'name', 'filesystem', 'capacity_gb', 'used_gb', 'status'];

    public function pool(): BelongsTo
    {
        return $this->belongsTo(NasStoragePool::class, 'nas_storage_pool_id');
    }

    public function sharedFolders(): HasMany
    {
        return $this->hasMany(NasSharedFolder::class);
    }
}
