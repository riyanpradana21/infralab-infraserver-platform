<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProxmoxCluster extends Model
{
    use SoftDeletes;

    protected $fillable = ['name', 'quorum_status', 'version', 'status', 'expected_votes'];

    public function nodes(): HasMany
    {
        return $this->hasMany(ProxmoxNode::class);
    }
}
