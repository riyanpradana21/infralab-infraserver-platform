<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OltAlarm extends Model
{
    protected $fillable = ['olt_id', 'onu_id', 'alarm_code', 'severity', 'message', 'is_resolved', 'occurred_at', 'resolved_at'];

    protected function casts(): array
    {
        return ['is_resolved' => 'boolean', 'occurred_at' => 'datetime', 'resolved_at' => 'datetime'];
    }

    public function olt(): BelongsTo
    {
        return $this->belongsTo(Olt::class);
    }

    public function onu(): BelongsTo
    {
        return $this->belongsTo(Onu::class);
    }
}
