<?php

namespace Modules\AssetManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\AssetManagement\Models\Asset;
use Modules\AssetManagement\Models\AssetAssignment;
use Modules\AssetManagement\Models\VehicleList;

class AssetAssignmentController extends Controller
{
    public function types()
    {
        $rows = DB::table('asset_assignment_types')->where('is_active', true)->orderBy('id')->get()->map(function ($row) {
            $row->fields = json_decode($row->fields ?: '[]', true) ?: [];
            return $row;
        });
        return response()->json(['data' => $rows]);
    }

    public function index(Request $request)
    {
        $query = AssetAssignment::query()->with(['asset:id,code,name,status,category_id', 'vehicle:id,name,registration_number,vehicle_type', 'assignmentType:id,name,code']);
        $query->when($request->asset_id, fn ($q, $id) => $q->where('asset_id', $id));
        $query->when($request->status, fn ($q, $status) => $q->where('status', $status));
        $query->when($request->assigned_to_type, fn ($q, $type) => $q->where('assigned_to_type', $type));
        $query->when($request->search, function ($q, $search) {
            $q->where(function ($sub) use ($search) {
                $sub->where('code', 'like', "%{$search}%")
                    ->orWhere('assigned_to_name', 'like', "%{$search}%")
                    ->orWhereHas('asset', fn ($asset) => $asset->where('name', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%"))
                    ->orWhereHas('vehicle', fn ($vehicle) => $vehicle->where('name', 'like', "%{$search}%"));
            });
        });

        return response()->json($query->latest()->paginate($request->integer('per_page', 15)));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'asset_id' => 'required|exists:assets,id',
            'assignment_type' => 'required|exists:asset_assignment_types,code',
            'assigned_to_id' => 'nullable|integer|min:1',
            'assigned_to_name' => 'required|string|max:255',
            'assigned_date' => 'required|date',
            'expected_return_date' => 'nullable|date|after_or_equal:assigned_date',
            'assignment_remarks' => 'nullable|string',
            'field_values' => 'nullable|array',
        ]);

        $assignment = DB::transaction(function () use ($data) {
            $asset = Asset::query()->lockForUpdate()->findOrFail($data['asset_id']);
            if ($asset->status !== 'Available') {
                throw ValidationException::withMessages(['asset_id' => 'Only available assets can be assigned.']);
            }

            $type = DB::table('asset_assignment_types')->where('code', $data['assignment_type'])->where('is_active', true)->first();
            if (!$type) {
                throw ValidationException::withMessages(['assignment_type' => 'Invalid assignment type.']);
            }

            $targetType = $type->target_type;
            $targetId = $data['assigned_to_id'] ?? null;
            if ($targetType === 'vehicle') {
                $vehicle = VehicleList::query()->lockForUpdate()->find($targetId);
                if (!$vehicle || $vehicle->status !== 'Active') {
                    throw ValidationException::withMessages(['assigned_to_id' => 'Select an active vehicle.']);
                }
            } elseif ($targetType === 'asset') {
                $targetAsset = Asset::query()->lockForUpdate()->find($targetId);
                if (!$targetAsset || $targetAsset->id === $asset->id) {
                    throw ValidationException::withMessages(['assigned_to_id' => 'Select a different valid asset.']);
                }
                if ($targetAsset->status === 'Disposed') {
                    throw ValidationException::withMessages(['assigned_to_id' => 'Disposed assets cannot receive assets.']);
                }
            } elseif (!$targetId && $targetType === 'employee') {
                throw ValidationException::withMessages(['assigned_to_id' => 'Employee ID is required.']);
            }

            if (AssetAssignment::where('asset_id', $asset->id)->where('status', 'Assigned')->exists()) {
                throw ValidationException::withMessages(['asset_id' => 'This asset already has an active assignment.']);
            }

            $fields = json_decode($type->fields ?: '[]', true) ?: [];
            foreach ($fields as $field) {
                if (($field['required'] ?? false) && blank($data['field_values'][$field['key']] ?? null)) {
                    throw ValidationException::withMessages(["field_values.{$field['key']}" => "{$field['label']} is required."]);
                }
            }

            $assignment = new AssetAssignment();
            $assignment->forceFill([
                'code' => getGenerateCode(AssetAssignment::class, 'code', 'ASGN'),
                'asset_id' => $asset->id,
                'assignment_type_id' => $type->id,
                'vehicle_id' => $targetType === 'vehicle' ? $targetId : null,
                'assigned_to_type' => $targetType,
                'assigned_to_id' => $targetId,
                'assigned_to_name' => $data['assigned_to_name'],
                'assigned_date' => $data['assigned_date'],
                'expected_return_date' => $data['expected_return_date'] ?? null,
                'assignment_remarks' => $data['assignment_remarks'] ?? null,
                'field_values' => $data['field_values'] ?? [],
                'status' => 'Assigned',
                'created_by' => auth()->id(),
            ])->save();

            $asset->forceFill(['status' => 'Assigned', 'updated_by' => auth()->id()])->save();

            return $assignment->fresh(['asset', 'vehicle', 'assignmentType']);
        });

        return response()->json(['message' => 'Asset assigned successfully.', 'data' => $assignment], 201);
    }

    public function show(AssetAssignment $assetAssignment)
    {
        return response()->json(['data' => $assetAssignment->load(['asset', 'vehicle', 'assignmentType'])]);
    }
}
