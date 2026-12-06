<?php

namespace Modules\AssetManagement\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssignmentType extends Model
{
    protected $table = 'asset_assignment_types';
    protected $guarded = [];
    protected $casts = ['fields' => 'array', 'allow_multiple' => 'boolean', 'is_active' => 'boolean'];

    public function assignments(): HasMany
    {
        return $this->hasMany(AssetAssignment::class, 'assignment_type_id');
    }
}
