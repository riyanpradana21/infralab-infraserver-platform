<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NasSharedFolder extends Model
{
    protected $fillable = ['nas_volume_id', 'name', 'relative_path', 'quota_gb', 'access_mode', 'is_encrypted'];

    protected function casts(): array
    {
        return ['is_encrypted' => 'boolean'];
    }

    public function volume(): BelongsTo
    {
        return $this->belongsTo(NasVolume::class, 'nas_volume_id');
    }
}
