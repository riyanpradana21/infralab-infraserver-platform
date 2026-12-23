<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TeleportRole extends Model
{
    protected $fillable = ['name', 'max_session_ttl', 'allowed_logins', 'node_labels', 'require_session_mfa'];

    protected function casts(): array
    {
        return ['allowed_logins' => 'array', 'node_labels' => 'array', 'require_session_mfa' => 'boolean'];
    }
}
