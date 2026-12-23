<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VmSnapshot extends Model
{
    protected $fillable = ['virtual_machine_id', 'name', 'description', 'include_ram', 'size_mb'];

    protected function casts(): array
    {
        return ['include_ram' => 'boolean'];
    }

    public function virtualMachine(): BelongsTo
    {
        return $this->belongsTo(VirtualMachine::class);
    }
}
