<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SimulationServiceEvent extends Model
{
    protected $fillable = ['simulation_service_id', 'event_type', 'severity', 'message', 'payload'];

    protected function casts(): array
    {
        return ['payload' => 'array'];
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(SimulationService::class, 'simulation_service_id');
    }
}
