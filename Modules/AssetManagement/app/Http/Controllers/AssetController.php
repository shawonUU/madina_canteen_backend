<?php

namespace Modules\AssetManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Modules\AssetManagement\Models\Asset;
use Modules\AssetManagement\Models\AssetAssignment;
use Picqer\Barcode\BarcodeGeneratorSVG;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\SvgWriter;

class AssetController extends Controller
{
    public function index(Request $request)
    {
        $query = Asset::query()->with([
            'category:id,name,code',
            'subCategory:id,name,code,asset_category_id',
            'group:id,name,code,asset_sub_category_id',
        ]);

        $query->when($request->filled('search'), function ($query) use ($request) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('serial_number', 'like', "%{$search}%")
                    ->orWhere('brand', 'like', "%{$search}%")
                    ->orWhere('model', 'like', "%{$search}%");
            });
        });

        // $query->when($request->filled('status'), fn ($q) =>
        //     $q->where('status', $request->status)
        // );

        $query->when($request->filled('category_id'), fn ($q) =>
            $q->where('category_id', $request->category_id)
        );

        $query->when($request->filled('sub_category_id'), fn ($q) =>
            $q->where('sub_category_id', $request->sub_category_id)
        );

        $query->when($request->filled('group_id'), fn ($q) =>
            $q->where('group_id', $request->group_id)
        );

        $query->when($request->filled('purchase_date'), fn ($q) =>
            $q->whereDate('purchase_date', $request->purchase_date)
        );

        return response()->json(
            $query->latest()->paginate(
                $request->integer('per_page', 15)
            )
        );
    }

    public function store(Request $request)
    {
        $data = $this->validateAssetData($request);

        $asset = DB::transaction(function () use ($data) {
            $asset = new Asset();

            $newCode = getGenerateCode(Asset::class, 'code', 'ASET');

            $asset->forceFill(array_merge($data, [
                'code' => $newCode,
                'slug' => strtoupper(str_replace(' ', '', $data['name'] . '-' . $newCode)),
                'public_token' => Str::random(64),
                'status' => 'Available',
                'created_by' => auth()->id(),
            ]))->save();

            return $asset->fresh()->load([
                'category:id,name,code',
                'subCategory:id,name,code,asset_category_id',
                'group:id,name,code,asset_sub_category_id',
            ]);
        });

        return response()->json([
            'message' => 'Asset created successfully.',
            'data' => $asset,
        ], 201);
    }

    public function show(Asset $asset)
    {
        return response()->json([
            'data' => $asset->load([
                'category:id,name,code',
                'subCategory:id,name,code,asset_category_id',
                'group:id,name,code,asset_sub_category_id',
            ]),
        ]);
    }

    public function update(Request $request, Asset $asset)
    {
        $data = $this->validateAssetData($request, $asset);

        $data['updated_by'] = auth()->id();

        $asset->forceFill($data)->save();

        return response()->json([
            'message' => 'Asset updated successfully.',
            'data' => $asset->fresh()->load([
                'category:id,name,code',
                'subCategory:id,name,code,asset_category_id',
                'group:id,name,code,asset_sub_category_id',
            ]),
        ]);
    }

    private function validateAssetData(
        Request $request,
        ?Asset $asset = null
    ): array {
        $data = $request->validate([
            'name' => [
                $asset ? 'sometimes' : 'required',
                'string',
                'max:255',
                Rule::unique('assets', 'name')->ignore($asset?->id),
            ],

            'category_id' => [
                'nullable',
                'required_with:sub_category_id,group_id',
                'exists:asset_categories,id',
            ],

            'sub_category_id' => [
                'nullable',
                'required_with:group_id',
                'exists:asset_sub_categories,id',
            ],

            'group_id' => [
                'nullable',
                'exists:asset_groups,id',
            ],

            'brand' => 'nullable|string|max:255',
            'model' => 'nullable|string|max:255',

            'serial_number' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('assets', 'serial_number')->ignore($asset?->id),
            ],

            'purchase_date' => [
                $asset ? 'sometimes' : 'required',
                'date',
            ],

            'purchase_price' => [
                $asset ? 'sometimes' : 'required',
                'numeric',
                'min:0',
            ],

            'supplier_name' => 'nullable|string|max:255',
            'invoice_number' => 'nullable|string|max:255',
            'warranty_expiry_date' => 'nullable|date',
            'image' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'remarks' => 'nullable|string',
        ]);

        $categoryId = array_key_exists('category_id', $data)
            ? $data['category_id']
            : $asset?->category_id;

        $subCategoryId = array_key_exists('sub_category_id', $data)
            ? $data['sub_category_id']
            : $asset?->sub_category_id;

        $groupId = array_key_exists('group_id', $data)
            ? $data['group_id']
            : $asset?->group_id;

        if ($subCategoryId) {
            $subCategory = DB::table('asset_sub_categories')
                ->where('id', $subCategoryId)
                ->first();

            if (
                !$subCategory ||
                $subCategory->asset_category_id != $categoryId
            ) {
                throw ValidationException::withMessages([
                    'sub_category_id' => [
                        'The selected sub category does not belong to the selected category.',
                    ],
                ]);
            }
        }

        if ($groupId) {
            $group = DB::table('asset_groups')
                ->where('id', $groupId)
                ->first();

            if (
                !$group ||
                $group->asset_sub_category_id != $subCategoryId
            ) {
                throw ValidationException::withMessages([
                    'group_id' => [
                        'The selected group does not belong to the selected sub category.',
                    ],
                ]);
            }
        }

        return $data;
    }

    public function destroy(Asset $asset)
    {
        if (
            $asset->status === 'Assigned' ||
            AssetAssignment::where('asset_id', $asset->id)->exists()
        ) {
            return response()->json([
                'message' => 'This asset has assignment history and cannot be deleted.',
            ], 422);
        }

        $asset->delete();

        return response()->json([
            'message' => 'Asset deleted successfully.',
        ]);
    }

    private function publicUrl(Asset $asset): string
    {
        if (!$asset->public_token) {
            $asset->forceFill([
                'public_token' => Str::random(64),
            ])->save();
        }

        $frontendUrl = rtrim(
            config(
                'services.asset_tracking.frontend_url',
                env(
                    'ASSET_TRACKING_FRONTEND_URL',
                    'https://support.madinamaritime.com'
                )
            ),
            '/'
        );

        return $frontendUrl . '/asset-tracking/' . $asset->public_token;
    }

    public function barcode(Asset $asset)
    {
        $generator = new BarcodeGeneratorSVG();

        $svg = $generator->getBarcode(
            $asset->slug,
            $generator::TYPE_CODE_128,
            2,
            80
        );

        $svg = preg_replace(
            '/^\s*<\?xml[^?]*\?>\s*/',
            '',
            $svg
        );

        return response(trim($svg), 200)
            ->header('Content-Type', 'image/svg+xml; charset=UTF-8')
            ->header(
                'Content-Disposition',
                'inline; filename="' . $asset->code . '-barcode.svg"'
            );
    }

    public function qrCode(Asset $asset)
    {
        $result = (new Builder(
            writer: new SvgWriter(),
            data: $this->publicUrl($asset),
            size: 300,
            margin: 10
        ))->build();

        $svg = $result->getString();

        $svg = preg_replace('/^\xEF\xBB\xBF/', '', $svg);

        $svg = preg_replace(
            '/^\s*<\?xml[^?]*\?>\s*/',
            '',
            $svg
        );

        return response(trim($svg), 200)
            ->header('Content-Type', 'image/svg+xml; charset=UTF-8')
            ->header(
                'Content-Disposition',
                'inline; filename="' . $asset->code . '-qr-code.svg"'
            );
    }

    private function resolveAssignmentTarget(AssetAssignment $assignment): ?array
    {
        return match ($assignment->assignment_type) {
            'Employee Assignment' => [
                'type' => 'employee',
                'id' => $assignment->employee_id,
                'name' => $assignment->employee?->name,
            ],

            'Department Assignment' => [
                'type' => 'department',
                'id' => $assignment->department_id,
                'name' => $assignment->department?->name,
            ],

            'Asset To Asset Assignment' => [
                'type' => 'asset',
                'id' => $assignment->assigned_to_asset_id,
                'name' => $assignment->assignedToAsset?->name,
                'code' => $assignment->assignedToAsset?->code,
            ],

            // 'Project Assignment' => [
            //     'type' => 'project',
            //     'id' => $assignment->project_id,
            //     'name' => $assignment->project?->name,
            // ],

            default => null,
        };
    }

    public function publicTracking(string $token)
    {
        $asset = Asset::query()
            ->with([
                'category:id,name,code',
                'subCategory:id,name,code,asset_category_id',
                'group:id,name,code,asset_sub_category_id',
            ])
            ->where('public_token', $token)
            ->firstOrFail();

        $assignments = AssetAssignment::query()
            ->with([
                'assignedToAsset:id,code,name,status',
                'employee:id,name,code',
                'department:id,name,code',
                'componentPosition:id,code,name',
            ])
            ->where('asset_id', $asset->id)
            ->orderBy('assigned_date')
            ->orderBy('id')
            ->get();

        $history = collect();

        foreach ($assignments as $assignment) {
            $assignedTo = $this->resolveAssignmentTarget($assignment);

            $componentPosition = $assignment->componentPosition
                ? [
                    'id' => $assignment->componentPosition->id,
                    'code' => $assignment->componentPosition->code,
                    'name' => $assignment->componentPosition->name,
                ]
                : $assignment->component_position;

            // Assignment event
            $history->push([
                'id' => 'assignment-' . $assignment->id,
                'assignment_id' => $assignment->id,
                'event_order' => 1,
                'event_type' => 'assigned',
                'event_title' => 'Assigned To',
                'event_date' => $assignment->assigned_date,
                'description' => $assignment->assignment_remarks,
                'assignment_type' => $assignment->assignment_type,
                'assigned_to' => $assignedTo,
                'component_position' => $componentPosition,
                'details' => [
                    'assignment_code' => $assignment->code,
                    'component_position' => $componentPosition,
                    'component_position_id' => $assignment->component_position_id,
                    'expected_return_date' => $assignment->expected_return_date,
                    'status' => $assignment->status,
                ],
            ]);

            // Return event
            if ($assignment->returned_date) {
                $history->push([
                    'id' => 'return-' . $assignment->id,
                    'assignment_id' => $assignment->id,
                    'event_order' => 2,
                    'event_type' => 'returned',
                    'event_title' => 'Returned From',
                    'event_date' => $assignment->returned_date,
                    'description' => $assignment->return_remarks,
                    'assignment_type' => $assignment->assignment_type,
                    'assigned_to' => $assignedTo,
                    'component_position' => $componentPosition,
                    'details' => [
                        'assignment_code' => $assignment->code,
                        'component_position' => $componentPosition,
                        'return_condition' => $assignment->return_condition,
                    ],
                ]);
            }
        }

        $history = $history
            ->values()
            ->map(function ($event) {
                unset($event['assignment_id'], $event['event_order']);

                return $event;
            });

        $currentAssignments = $assignments
            ->where('status', 'Assigned')
            ->values()
            ->map(function ($assignment) {
                $assignedTo = $this->resolveAssignmentTarget($assignment);

                $componentPosition = $assignment->componentPosition
                    ? [
                        'id' => $assignment->componentPosition->id,
                        'code' => $assignment->componentPosition->code,
                        'name' => $assignment->componentPosition->name,
                    ]
                    : $assignment->component_position;

                return [
                    'id' => $assignment->id,
                    'code' => $assignment->code,
                    'assignment_type' => $assignment->assignment_type,
                    'assigned_date' => $assignment->assigned_date,
                    'expected_return_date' => $assignment->expected_return_date,
                    'component_position' => $componentPosition,
                    'component_position_id' => $assignment->component_position_id,
                    'assigned_to' => $assignedTo,
                    'assigned_to_type' => $assignedTo['type'] ?? null,
                    'assigned_to_id' => $assignedTo['id'] ?? null,
                    'assigned_to_name' => $assignedTo['name'] ?? null,
                    'status' => $assignment->status,
                ];
            });

        return response()->json([
            'success' => true,
            'data' => [
                'asset' => [
                    'id' => $asset->id,
                    'code' => $asset->code,
                    'slug' => $asset->slug,
                    'name' => $asset->name,
                    'category' => $asset->category,
                    'sub_category' => $asset->subCategory,
                    'group' => $asset->group,
                    'brand' => $asset->brand,
                    'model' => $asset->model,
                    'serial_number' => $asset->serial_number,
                    'purchase_date' => $asset->purchase_date,
                    'purchase_price' => $asset->purchase_price,
                    'supplier_name' => $asset->supplier_name,
                    'invoice_number' => $asset->invoice_number,
                    'warranty_expiry_date' => $asset->warranty_expiry_date,
                    'status' => $asset->status,
                    'description' => $asset->description,
                    'image' => $asset->image,
                ],
                'current_assignments' => $currentAssignments,
                'history' => $history,
            ],
        ]);
    }
}
