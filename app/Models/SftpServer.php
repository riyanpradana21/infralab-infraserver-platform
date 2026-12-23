<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SftpServer extends Model
{
    protected $fillable = ['name', 'host', 'port', 'api_url', 'status', 'active_connections', 'quota_total_mb', 'quota_used_mb'];

    public function users(): HasMany
    {
        return $this->hasMany(SftpUser::class);
    }

    public function directories(): HasMany
    {
        return $this->hasMany(SftpDirectory::class);
    }

    public function transfers(): HasMany
    {
        return $this->hasMany(SftpTransfer::class);
    }
}
