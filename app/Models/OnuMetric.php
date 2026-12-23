<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OnuMetric extends Model
{
    protected $fillable = ['onu_id', 'rx_power_dbm', 'tx_power_dbm', 'temperature_c', 'recorded_at'];

    protected function casts(): array
    {
        return ['recorded_at' => 'datetime'];
    }

    public function onu(): BelongsTo
    {
        return $this->belongsTo(Onu::class);
    }
}
