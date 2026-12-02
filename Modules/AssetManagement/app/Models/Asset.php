<?php

namespace Modules\AssetManagement\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Asset extends Model
{
    protected $guarded = [];

    public function assignments(): HasMany
    {
        return $this->hasMany(AssetAssignment::class);
    }
}
