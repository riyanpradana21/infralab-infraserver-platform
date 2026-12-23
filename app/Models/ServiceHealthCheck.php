<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceHealthCheck extends Model
{
    protected $fillable = ['simulation_service_id', 'status', 'response_time_ms', 'details', 'checked_at'];

    protected function casts(): array
    {
        return ['checked_at' => 'datetime'];
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(SimulationService::class, 'simulation_service_id');
    }
}
