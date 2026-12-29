<?php

namespace Modules\AssetManagement\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\HRM\Models\Department;
use Modules\HRM\Models\Employee;

class AssetAssignment extends Model
{
    protected $guarded = [];

    protected $casts = ['field_values' => 'array'];

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    public function assignedToAsset()
    {
        return $this->belongsTo(Asset::class, 'assigned_to_asset_id');
    }

    public function assignmentType(): BelongsTo
    {
        return $this->belongsTo(AssignmentType::class, 'assignment_type_id');
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(VehicleList::class, 'vehicle_id');
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function componentPosition()
    {
        return $this->belongsTo(ComponentPosition::class, 'component_position_id');
    }

    // public function project()
    // {
    //     return $this->belongsTo(Project::class);
    // }
}
