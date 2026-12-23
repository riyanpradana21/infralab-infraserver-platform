<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RackDevice extends Model
{
    protected $fillable = ['rack_id', 'device_type', 'device_id', 'label', 'u_start', 'u_height', 'status'];

    public function rack(): BelongsTo
    {
        return $this->belongsTo(Rack::class);
    }
}
