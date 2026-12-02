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
    public function index(Request $request)
    {
        $query = AssetAssignment::query()->with([
            'asset:id,code,name,brand,model,status',
            'vehicle:id,name,registration_number,vehicle_type',
        ]);

        $query->when($request->asset_id, fn ($q, $id) => $q->where('asset_id', $id));
        $query->when($request->vehicle_id, fn ($q, $id) => $q->where('vehicle_id', $id));
        $query->when($request->status, fn ($q, $status) => $q->where('status', $status));
        $query->when($request->search, function ($q, $search) {
            $q->where(function ($sub) use ($search) {
                $sub->where('code', 'like', "%{$search}%")
                    ->orWhereHas('asset', fn ($asset) => $asset->where('name', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%"))
                    ->orWhereHas('vehicle', fn ($vehicle) => $vehicle->where('name', 'like', "%{$search}%")->orWhere('registration_number', 'like', "%{$search}%"));
            });
        });

        return response()->json($query->latest()->paginate($request->integer('per_page', 15)));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'asset_id' => 'required|exists:assets,id',
            'vehicle_id' => 'required|exists:vehicle_lists,id',
            'assigned_date' => 'required|date',
            'expected_return_date' => 'nullable|date|after_or_equal:assigned_date',
            'position' => 'nullable|in:Front-Left,Front-Right,Rear-Left,Rear-Right',
            'assignment_remarks' => 'nullable|string',
        ]);

        $assignment = DB::transaction(function () use ($data) {
            $asset = Asset::query()->lockForUpdate()->findOrFail($data['asset_id']);
            $vehicle = VehicleList::query()->lockForUpdate()->findOrFail($data['vehicle_id']);

            if ($asset->status !== 'Available') {
                throw ValidationException::withMessages([
                    'asset_id' => 'Only available assets can be assigned.',
                ]);
            }

            if ($vehicle->status !== 'Active') {
                throw ValidationException::withMessages([
                    'vehicle_id' => 'This vehicle is inactive.',
                ]);
            }

            if (AssetAssignment::where('asset_id', $asset->id)->where('status', 'Assigned')->exists()) {
                throw ValidationException::withMessages([
                    'asset_id' => 'This asset is already assigned.',
                ]);
            }

            if ($data['position'] && AssetAssignment::where('vehicle_id', $vehicle->id)
                ->where('position', $data['position'])->where('status', 'Assigned')->exists()) {
                throw ValidationException::withMessages([
                    'position' => 'This vehicle position is already occupied.',
                ]);
            }

            $assignment = new AssetAssignment();
            $assignment->forceFill(array_merge($data, [
                'code' => getGenerateCode(AssetAssignment::class, 'code', 'ASGN'),
                'status' => 'Assigned',
                'created_by' => auth()->id(),
            ]))->save();

            $asset->forceFill([
                'status' => 'Assigned',
                'updated_by' => auth()->id(),
            ])->save();

            return $assignment->fresh(['asset', 'vehicle']);
        });

        return response()->json([
            'message' => 'Asset assigned to vehicle successfully.',
            'data' => $assignment,
        ], 201);
    }

    public function show(AssetAssignment $assetAssignment)
    {
        return response()->json([
            'data' => $assetAssignment->load(['asset', 'vehicle']),
        ]);
    }
}
