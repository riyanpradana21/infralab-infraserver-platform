<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SftpDirectory extends Model
{
    protected $fillable = ['sftp_server_id', 'path', 'owner_username', 'permissions'];

    public function server(): BelongsTo
    {
        return $this->belongsTo(SftpServer::class, 'sftp_server_id');
    }
}
