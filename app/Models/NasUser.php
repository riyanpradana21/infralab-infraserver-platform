<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NasUser extends Model
{
    protected $fillable = ['nas_device_id', 'username', 'role', 'quota_gb', 'is_active', 'folder_permissions'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'folder_permissions' => 'array'];
    }

    public function nasDevice(): BelongsTo
    {
        return $this->belongsTo(NasDevice::class);
    }
}
