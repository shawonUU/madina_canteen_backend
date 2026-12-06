<?php

namespace Modules\AssetManagement\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssetAssignment extends Model
{
    protected $guarded = [];

    protected $casts = ['field_values' => 'array'];

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    public function assignmentType(): BelongsTo
    {
        return $this->belongsTo(AssignmentType::class, 'assignment_type_id');
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(VehicleList::class, 'vehicle_id');
    }
}
