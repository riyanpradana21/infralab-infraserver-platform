<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TerminalCommand extends Model
{
    protected $fillable = ['terminal_session_id', 'command', 'output', 'exit_code'];

    public function session(): BelongsTo
    {
        return $this->belongsTo(TerminalSession::class, 'terminal_session_id');
    }
}
