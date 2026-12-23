<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OltPonPort extends Model
{
    protected $fillable = ['olt_id', 'olt_slot_id', 'port_name', 'technology', 'status', 'tx_power_dbm', 'utilization_percent', 'max_onus'];

    public function olt(): BelongsTo
    {
        return $this->belongsTo(Olt::class);
    }

    public function slot(): BelongsTo
    {
        return $this->belongsTo(OltSlot::class, 'olt_slot_id');
    }

    public function onus(): HasMany
    {
        return $this->hasMany(Onu::class);
    }
}
