<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NasFileActivity extends Model
{
    protected $fillable = ['nas_device_id', 'username', 'action', 'file_path', 'file_size_bytes'];

    public function nasDevice(): BelongsTo
    {
        return $this->belongsTo(NasDevice::class);
    }
}
