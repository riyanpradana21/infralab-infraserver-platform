<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SftpTransfer extends Model
{
    protected $fillable = ['sftp_server_id', 'username', 'direction', 'file_path', 'file_size_bytes', 'status', 'client_ip'];

    public function server(): BelongsTo
    {
        return $this->belongsTo(SftpServer::class, 'sftp_server_id');
    }
}
