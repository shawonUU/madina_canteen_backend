<?php

namespace Modules\AssetManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Modules\AssetManagement\Models\Asset;
use Modules\AssetManagement\Models\AssetAssignment;
use Modules\AssetManagement\Models\ComponentPosition;

class AssetAssignmentController extends Controller
{
    public function index(Request $request)
    {
        $query = AssetAssignment::query()->with([
            'asset:id,code,name,status,category_id,sub_category_id,group_id',
            'assignedToAsset:id,code,name,status',
            'componentPosition:id,code,name',
        ]);

        $query->when($request->filled('asset_id'), fn ($q) =>
            $q->where('asset_id', $request->asset_id)
        );

        $query->when($request->filled('assignment_type'), fn ($q) =>
            $q->where('assignment_type', $request->assignment_type)
        );

        $query->when($request->filled('status'), fn ($q) =>
            $q->where('status', $request->status)
        );

        $query->when($request->filled('employee_id'), fn ($q) =>
            $q->where('employee_id', $request->employee_id)
        );

        $query->when($request->filled('department_id'), fn ($q) =>
            $q->where('department_id', $request->department_id)
        );

        $query->when($request->filled('project_id'), fn ($q) =>
            $q->where('project_id', $request->project_id)
        );

        $query->when($request->filled('assigned_to_asset_id'), fn ($q) =>
            $q->where('assigned_to_asset_id', $request->assigned_to_asset_id)
        );

        $query->when($request->filled('component_position_id'), fn ($q) =>
            $q->where('component_position_id', $request->component_position_id)
        );

        $query->when($request->filled('search'), function ($q) use ($request) {
            $search = $request->search;

            $q->where(function ($sub) use ($search) {
                $sub->where('code', 'like', "%{$search}%")
                    ->orWhere('component_position', 'like', "%{$search}%")
                    ->orWhereHas('componentPosition', function ($position) use ($search) {
                        $position->where('name', 'like', "%{$search}%")
                            ->orWhere('code', 'like', "%{$search}%");
                    })
                    ->orWhereHas('asset', function ($asset) use ($search) {
                        $asset->where('name', 'like', "%{$search}%")
                            ->orWhere('code', 'like', "%{$search}%");
                    })
                    ->orWhereHas('assignedToAsset', function ($asset) use ($search) {
                        $asset->where('name', 'like', "%{$search}%")
                            ->orWhere('code', 'like', "%{$search}%");
                    });
            });
        });

        return response()->json(
            $query->latest()->paginate(
                $request->integer('per_page', 15)
            )
        );
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'asset_id' => 'required|exists:assets,id',

            'assignment_type' => [
                'required',
                Rule::in([
                    'Employee Assignment',
                    'Department Assignment',
                    'Asset To Asset Assignment',
                    'Project Assignment',
                ]),
            ],

            'employee_id' => 'nullable|exists:employees,id',
            'department_id' => 'nullable|exists:departments,id',
            'assigned_to_asset_id' => 'nullable|exists:assets,id',
            'project_id' => 'nullable|exists:projects,id',

            'component_position_id' => [
                'nullable',
                'exists:component_positions,id',
            ],

            'component_position' => 'nullable|string|max:255',

            'assigned_date' => 'required|date',
            'expected_return_date' => 'nullable|date|after_or_equal:assigned_date',
            'assignment_remarks' => 'nullable|string',
        ]);

        $this->validateAssignmentTarget($data);

        $assignment = DB::transaction(function () use ($data) {
            $asset = Asset::query()
                ->lockForUpdate()
                ->findOrFail($data['asset_id']);

            if ($asset->status === 'Assigned') {
                throw ValidationException::withMessages([
                    'asset_id' => [
                        'Only available assets can be assigned.',
                    ],
                ]);
            }

            $activeAssignment = AssetAssignment::query()
                ->where('asset_id', $asset->id)
                ->where('status', 'Assigned')
                ->exists();

            if ($activeAssignment) {
                throw ValidationException::withMessages([
                    'asset_id' => [
                        'This asset already has an active assignment.',
                    ],
                ]);
            }

            if ($data['assignment_type'] === 'Asset To Asset Assignment') {
                $assignedToAsset = Asset::query()
                    ->lockForUpdate()
                    ->findOrFail($data['assigned_to_asset_id']);

                if ($assignedToAsset->id === $asset->id) {
                    throw ValidationException::withMessages([
                        'assigned_to_asset_id' => [
                            'An asset cannot be assigned to itself.',
                        ],
                    ]);
                }

                if ($assignedToAsset->status === 'Disposed') {
                    throw ValidationException::withMessages([
                        'assigned_to_asset_id' => [
                            'Disposed assets cannot receive assets.',
                        ],
                    ]);
                }
            }

            $componentPositionId = null;
            $componentPositionName = null;

            if ($data['assignment_type'] === 'Asset To Asset Assignment') {
                if (!empty($data['component_position_id'])) {
                    $componentPosition = ComponentPosition::query()
                        ->findOrFail($data['component_position_id']);

                    $componentPositionId = $componentPosition->id;
                    $componentPositionName = $componentPosition->name;
                } else {
                    $componentPositionName = $data['component_position'] ?? null;
                }
            }

            $assignment = new AssetAssignment();

            $assignment->forceFill([
                'code' => getGenerateCode(
                    AssetAssignment::class,
                    'code',
                    'ASGN'
                ),

                'assignment_type' => $data['assignment_type'],
                'asset_id' => $asset->id,

                'employee_id' =>
                    $data['assignment_type'] === 'Employee Assignment'
                        ? ($data['employee_id'] ?? null)
                        : null,

                'department_id' =>
                    $data['assignment_type'] === 'Department Assignment'
                        ? ($data['department_id'] ?? null)
                        : null,

                'assigned_to_asset_id' =>
                    $data['assignment_type'] === 'Asset To Asset Assignment'
                        ? $data['assigned_to_asset_id']
                        : null,

                'project_id' =>
                    $data['assignment_type'] === 'Project Assignment'
                        ? ($data['project_id'] ?? null)
                        : null,

                'component_position_id' => $componentPositionId,
                'component_position' => $componentPositionName,

                'assigned_date' => $data['assigned_date'],
                'expected_return_date' => $data['expected_return_date'] ?? null,
                'assignment_remarks' => $data['assignment_remarks'] ?? null,
                'status' => 'Assigned',
                'created_by' => auth()->id(),
            ])->save();

            $asset->forceFill([
                'status' => 'Assigned',
                'updated_by' => auth()->id(),
            ])->save();

            return $assignment->fresh([
                'asset',
                'assignedToAsset',
                'componentPosition',
            ]);
        });

        return response()->json([
            'message' => 'Asset assigned successfully.',
            'data' => $assignment,
        ], 201);
    }

    public function show(AssetAssignment $assetAssignment)
    {
        return response()->json([
            'data' => $assetAssignment->load([
                'asset',
                'assignedToAsset',
                'componentPosition',
            ]),
        ]);
    }

    private function validateAssignmentTarget(array $data): void
    {
        $requiredFields = [
            'Employee Assignment' => 'employee_id',
            'Department Assignment' => 'department_id',
            'Asset To Asset Assignment' => 'assigned_to_asset_id',
            'Project Assignment' => 'project_id',
        ];

        $requiredField = $requiredFields[$data['assignment_type']];

        if (blank($data[$requiredField] ?? null)) {
            throw ValidationException::withMessages([
                $requiredField => [
                    'This field is required for the selected assignment type.',
                ],
            ]);
        }

        if (
            $data['assignment_type'] !== 'Asset To Asset Assignment' &&
            (
                !blank($data['component_position_id'] ?? null) ||
                !blank($data['component_position'] ?? null)
            )
        ) {
            throw ValidationException::withMessages([
                'component_position_id' => [
                    'Component position is only applicable for Asset To Asset Assignment.',
                ],
            ]);
        }
    }
}
