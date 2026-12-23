<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Onu extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'olt_id', 'olt_pon_port_id', 'onu_index', 'serial_number',
        'customer_name', 'model', 'status', 'rx_power_dbm', 'tx_power_dbm',
        'signal_quality', 'distance_m', 'uptime_seconds',
    ];

    public function olt(): BelongsTo
    {
        return $this->belongsTo(Olt::class);
    }

    public function ponPort(): BelongsTo
    {
        return $this->belongsTo(OltPonPort::class, 'olt_pon_port_id');
    }

    public function metrics(): HasMany
    {
        return $this->hasMany(OnuMetric::class);
    }

    public function alarms(): HasMany
    {
        return $this->hasMany(OltAlarm::class);
    }
}
