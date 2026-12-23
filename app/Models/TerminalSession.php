<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TerminalSession extends Model
{
    protected $fillable = ['session_uuid', 'user_id', 'target_type', 'target_id', 'target_name', 'current_directory', 'status', 'last_activity_at', 'closed_at'];

    protected function casts(): array
    {
        return ['last_activity_at' => 'datetime', 'closed_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function commands(): HasMany
    {
        return $this->hasMany(TerminalCommand::class);
    }
}
