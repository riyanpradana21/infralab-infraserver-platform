<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Olt extends Model
{
    use SoftDeletes;

    protected $fillable = ['name', 'vendor', 'model', 'management_ip', 'firmware_version', 'status', 'temperature_c', 'uptime_seconds'];

    public function slots(): HasMany
    {
        return $this->hasMany(OltSlot::class);
    }

    public function ponPorts(): HasMany
    {
        return $this->hasMany(OltPonPort::class);
    }

    public function onus(): HasMany
    {
        return $this->hasMany(Onu::class);
    }

    public function alarms(): HasMany
    {
        return $this->hasMany(OltAlarm::class);
    }
}
