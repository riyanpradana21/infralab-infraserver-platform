<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OltSlot extends Model
{
    protected $fillable = ['olt_id', 'slot_number', 'board_type', 'status', 'temperature_c'];

    public function olt(): BelongsTo
    {
        return $this->belongsTo(Olt::class);
    }

    public function ponPorts(): HasMany
    {
        return $this->hasMany(OltPonPort::class);
    }
}
