<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApplicationSetting extends Model
{
    protected $fillable = ['key', 'value', 'type', 'group', 'is_encrypted', 'description'];

    protected function casts(): array
    {
        return ['is_encrypted' => 'boolean'];
    }
}
