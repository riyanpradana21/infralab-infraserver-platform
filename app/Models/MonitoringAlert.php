<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MonitoringAlert extends Model
{
    protected $fillable = ['source_type', 'source_id', 'source_name', 'severity', 'title', 'message', 'status', 'triggered_at', 'resolved_at'];

    protected function casts(): array
    {
        return ['triggered_at' => 'datetime', 'resolved_at' => 'datetime'];
    }
}
