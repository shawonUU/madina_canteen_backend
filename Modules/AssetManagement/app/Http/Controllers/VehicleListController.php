<?php

namespace Modules\AssetManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Modules\AssetManagement\Models\VehicleList;
use Modules\AssetManagement\Models\AssetAssignment;

use Illuminate\Support\Facades\DB;
class VehicleListController extends Controller
{
    public function index(Request $request)
    {
        $query = VehicleList::query();

        $query->when($request->search, function ($query, $search) {
            $query->where(function ($q) use ($search) {
                $q->where('registration_number', 'like', "%{$search}%")
                    ->orWhere('chassis_number', 'like', "%{$search}%")
                    ->orWhere('engine_number', 'like', "%{$search}%");
            });
        });

        $query->when($request->status, fn ($q, $status) => $q->where('status', $status));

        return response()->json($query->latest()->paginate($request->integer('per_page', 15)));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            // 'asset_id' => 'required|exists:assets,id|unique:vehicle_lists,asset_id',
            'name' => 'required|unique:vehicle_lists,name',
            'registration_number' => 'nullable|string|max:255|unique:vehicle_lists,registration_number',
            'vehicle_type' => 'nullable|string|max:255',
            'chassis_number' => 'nullable|string|max:255|unique:vehicle_lists,chassis_number',
            'engine_number' => 'nullable|string|max:255|unique:vehicle_lists,engine_number',
            'manufacture_year' => 'nullable|integer|min:1900|max:2100',
            'fuel_type' => 'nullable|string|max:100',
            'fitness_expiry_date' => 'nullable|date',
            'tax_token_expiry_date' => 'nullable|date',
            'insurance_expiry_date' => 'nullable|date',
            'remarks' => 'nullable|string',
            'status' => 'nullable|in:Active,Inactive',
        ]);

        $data['status'] = $data['status'] ?? 'Active';
        $data['created_by'] = auth()->id();

        $vehicleList = new VehicleList();
        $vehicleList->forceFill($data)->save();

        return response()->json([
            'message' => 'Vehicle created successfully.',
            'data' => $vehicleList,
        ], 201);
    }

    public function show(VehicleList $vehicleList)
    {
        return response()->json([
            'data' => $vehicleList,
        ]);
    }

    public function update(Request $request, VehicleList $vehicleList)
    {
        $data = $request->validate([
            // 'asset_id' => ['sometimes', 'required', 'exists:assets,id', Rule::unique('vehicle_lists', 'asset_id')->ignore($vehicleList->id)],
            'name' => ['sometimes', 'required', Rule::unique('vehicle_lists', 'name')->ignore($vehicleList->id)],
            'registration_number' => ['sometimes', 'nullable', 'string', 'max:255', Rule::unique('vehicle_lists', 'registration_number')->ignore($vehicleList->id)],
            'vehicle_type' => 'nullable|string|max:255',
            'chassis_number' => ['nullable', 'string', 'max:255', Rule::unique('vehicle_lists', 'chassis_number')->ignore($vehicleList->id)],
            'engine_number' => ['nullable', 'string', 'max:255', Rule::unique('vehicle_lists', 'engine_number')->ignore($vehicleList->id)],
            'manufacture_year' => 'nullable|integer|min:1900|max:2100',
            'fuel_type' => 'nullable|string|max:100',
            'fitness_expiry_date' => 'nullable|date',
            'tax_token_expiry_date' => 'nullable|date',
            'insurance_expiry_date' => 'nullable|date',
            'remarks' => 'nullable|string',
            'status' => 'sometimes|required|in:Active,Inactive',
        ]);

        $data['updated_by'] = auth()->id();

        $vehicleList->forceFill($data)->save();

        return response()->json([
            'message' => 'Vehicle updated successfully.',
            'data' => $vehicleList->fresh(),
        ]);
    }

    public function destroy(VehicleList $vehicleList)
    {
        // if (
        //     AssetAssignment::where('asset_id', $vehicleList->asset_id)
        //         ->where('status', 'Assigned')
        //         ->exists()
        // ) {
        //     return response()->json([
        //         'message' => 'This vehicle has active assignments and cannot be deleted.',
        //     ], 422);
        // }

        $vehicleList->delete();

        return response()->json([
            'message' => 'Vehicle deleted successfully.',
        ]);
    }
}