<?php

namespace Modules\AssetManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\AssetManagement\Models\Asset;
use Modules\AssetManagement\Models\AssetAssignment;

class AssetReturnController extends Controller
{
    public function index(Request $request)
    {
        $query = AssetAssignment::query()
            ->with(['asset:id,code,name,status', 'vehicle:id,name,registration_number'])
            ->where('status', 'Assigned');

        $query->when($request->asset_id, fn ($q, $id) => $q->where('asset_id', $id));
        $query->when($request->assigned_to_type, fn ($q, $type) => $q->where('assigned_to_type', $type));

        return response()->json($query->latest()->paginate($request->integer('per_page', 15)));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'assignment_id' => 'required|exists:asset_assignments,id',
            'returned_date' => 'nullable|date',
            'return_condition' => 'required|in:Good,Damaged,Needs Repair',
            'return_remarks' => 'nullable|string',
        ]);

        $assignment = DB::transaction(function () use ($data) {
            $existing = AssetAssignment::findOrFail($data['assignment_id']);
            $asset = Asset::query()->lockForUpdate()->findOrFail($existing->asset_id);
            $assignment = AssetAssignment::query()->lockForUpdate()->findOrFail($existing->id);

            if ($assignment->status !== 'Assigned') {
                throw ValidationException::withMessages([
                    'assignment_id' => 'This assignment has already been returned or cancelled.',
                ]);
            }

            $returnedDate = $data['returned_date'] ?? now()->toDateString();

            if ($returnedDate < $assignment->assigned_date) {
                throw ValidationException::withMessages([
                    'returned_date' => 'Return date cannot be earlier than assignment date.',
                ]);
            }

            $assignment->forceFill([
                'returned_date' => $returnedDate,
                'return_condition' => $data['return_condition'],
                'return_remarks' => $data['return_remarks'] ?? null,
                'status' => 'Returned',
                'updated_by' => auth()->id(),
            ])->save();

            $hasActiveAssignment = AssetAssignment::where('asset_id', $asset->id)
                ->where('status', 'Assigned')->exists();

            if (!$hasActiveAssignment) {
                $asset->forceFill([
                    'status' => match ($data['return_condition']) {
                        'Damaged' => 'Damaged',
                        'Needs Repair' => 'Maintenance',
                        default => 'Available',
                    },
                    'updated_by' => auth()->id(),
                ])->save();
            }

            return $assignment->fresh(['asset', 'vehicle']);
        });

        return response()->json([
            'message' => 'Asset returned successfully.',
            'data' => $assignment,
        ]);
    }
}
