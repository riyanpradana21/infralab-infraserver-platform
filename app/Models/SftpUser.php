<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SftpUser extends Model
{
    protected $fillable = ['sftp_server_id', 'username', 'home_directory', 'permissions', 'quota_mb', 'used_mb', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function server(): BelongsTo
    {
        return $this->belongsTo(SftpServer::class, 'sftp_server_id');
    }
}
