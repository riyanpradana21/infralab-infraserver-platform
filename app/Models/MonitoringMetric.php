<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MonitoringMetric extends Model
{
    protected $fillable = ['source_type', 'source_id', 'source_name', 'metric_name', 'metric_value', 'unit', 'recorded_at'];

    protected function casts(): array
    {
        return ['recorded_at' => 'datetime'];
    }
}
