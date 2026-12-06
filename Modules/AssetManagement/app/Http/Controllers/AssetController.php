<?php

namespace Modules\AssetManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Modules\AssetManagement\Models\Asset;
use Modules\AssetManagement\Models\AssetAssignment;
use Picqer\Barcode\BarcodeGeneratorSVG;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\SvgWriter;

class AssetController extends Controller
{
    public function index(Request $request)
    {
        $query = Asset::query()->with('category:id,name,code');

        $query->when($request->search, function ($query, $search) {
            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('serial_number', 'like', "%{$search}%")
                    ->orWhere('brand', 'like', "%{$search}%")
                    ->orWhere('model', 'like', "%{$search}%");
            });
        });

        $query->when($request->status, fn ($q, $status) => $q->where('status', $status));
        $query->when($request->category_id, fn ($q, $id) => $q->where('category_id', $id));
        $query->when($request->purchase_date, fn ($q, $date) => $q->whereDate('purchase_date', $date));

        return response()->json($query->latest()->paginate($request->integer('per_page', 15)));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255|unique:assets,name',
            'category_id' => 'nullable|exists:asset_categories,id',
            'brand' => 'nullable|string|max:255',
            'model' => 'nullable|string|max:255',
            'serial_number' => 'nullable|string|max:255|unique:assets,serial_number',
            'purchase_date' => 'required|date',
            'purchase_price' => 'required|numeric|min:0',
            'supplier_name' => 'nullable|string|max:255',
            'invoice_number' => 'nullable|string|max:255',
            'warranty_expiry_date' => 'nullable|date',
            'image' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'remarks' => 'nullable|string',
        ]);

        $asset = DB::transaction(function () use ($data) {
            $asset = new Asset();
            $asset->forceFill(array_merge($data, [
                'code' => getGenerateCode(Asset::class, 'code', 'MML-AST'),
                'public_token' => Str::random(64),
                'status' => 'Available',
                'created_by' => auth()->id(),
            ]))->save();

            return $asset->fresh();
        });

        return response()->json([
            'message' => 'Asset created successfully.',
            'data' => $asset,
        ], 201);
    }

    public function show(Asset $asset)
    {
        return response()->json(['data' => $asset->load('category:id,name,code')]);
    }

    public function update(Request $request, Asset $asset)
    {
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255', Rule::unique('assets', 'name')->ignore($asset->id)],
            'category_id' => 'nullable|exists:asset_categories,id',
            'brand' => 'nullable|string|max:255',
            'model' => 'nullable|string|max:255',
            'serial_number' => ['nullable', 'string', 'max:255', Rule::unique('assets', 'serial_number')->ignore($asset->id)],
            'purchase_date' => 'sometimes|required|date',
            'purchase_price' => 'sometimes|required|numeric|min:0',
            'supplier_name' => 'nullable|string|max:255',
            'invoice_number' => 'nullable|string|max:255',
            'warranty_expiry_date' => 'nullable|date',
            'image' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'remarks' => 'nullable|string',
        ]);

        $data['updated_by'] = auth()->id();
        $asset->forceFill($data)->save();

        return response()->json([
            'message' => 'Asset updated successfully.',
            'data' => $asset->fresh(),
        ]);
    }

    public function destroy(Asset $asset)
    {
        if ($asset->status === 'Assigned' || AssetAssignment::where('asset_id', $asset->id)->exists()) {
            return response()->json([
                'message' => 'This asset has assignment history and cannot be deleted.',
            ], 422);
        }

        $asset->delete();

        return response()->json(['message' => 'Asset deleted successfully.']);
    }

    private function publicUrl(Asset $asset): string
    {
        if (!$asset->public_token) {
            $asset->forceFill(['public_token' => Str::random(64)])->save();
        }

        $frontendUrl = rtrim(
            config('services.asset_tracking.frontend_url', env('ASSET_TRACKING_FRONTEND_URL', 'https://support.madinamaritime.com')),
            '/'
        );

        return $frontendUrl . '/asset-tracking/' . $asset->public_token;
    }

    public function barcode(Asset $asset)
    {
        $generator = new BarcodeGeneratorSVG();
        $svg = $generator->getBarcode($asset->name, $generator::TYPE_CODE_128, 2, 80);
        $svg = preg_replace('/^\s*<\?xml[^?]*\?>\s*/', '', $svg);

        return response(trim($svg), 200)
            ->header('Content-Type', 'image/svg+xml; charset=UTF-8')
            ->header('Content-Disposition', 'inline; filename="' . $asset->code . '-barcode.svg"');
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
        $svg = preg_replace('/^\s*<\?xml[^?]*\?>\s*/', '', $svg);

        return response(trim($svg), 200)
            ->header('Content-Type', 'image/svg+xml; charset=UTF-8')
            ->header('Content-Disposition', 'inline; filename="' . $asset->code . '-qr-code.svg"');
    }

    public function publicTracking(string $token)
    {
        $asset = Asset::query()
            ->where('public_token', $token)
            ->firstOrFail();

        $assignments = AssetAssignment::query()
            ->with(['vehicle:id,name,registration_number,vehicle_type'])
            ->where('asset_id', $asset->id)
            ->orderBy('assigned_date')
            ->orderBy('id')
            ->get();

        $history = collect();

        $history->push([
            'id' => 'purchase-' . $asset->id,
            'event_type' => 'purchased',
            'event_title' => 'Asset Purchased',
            'event_date' => $asset->purchase_date,
            'description' => 'Asset registered in the asset register.',
            'vehicle' => null,
            'details' => [
                'supplier_name' => $asset->supplier_name,
                'invoice_number' => $asset->invoice_number,
            ],
        ]);

        foreach ($assignments as $assignment) {
            $vehicle = $assignment->vehicle ? [
                'id' => $assignment->vehicle->id,
                'name' => $assignment->vehicle->name,
                'registration_number' => $assignment->vehicle->registration_number,
                'vehicle_type' => $assignment->vehicle->vehicle_type,
            ] : null;

            $history->push([
                'id' => 'assignment-' . $assignment->id,
                'event_type' => 'assigned',
                'event_title' => 'Assigned to ' . ucfirst($assignment->assigned_to_type ?: 'Vehicle'),
                'event_date' => $assignment->assigned_date,
                'description' => $assignment->assignment_remarks,
                'vehicle' => $vehicle,
                'assigned_to' => [
                    'type' => $assignment->assigned_to_type ?: 'vehicle',
                    'id' => $assignment->assigned_to_id,
                    'name' => $assignment->assigned_to_name ?: ($vehicle['name'] ?? null),
                ],
                'field_values' => $assignment->field_values,
                'details' => [
                    'assignment_code' => $assignment->code,
                    'position' => $assignment->position,
                    'expected_return_date' => $assignment->expected_return_date,
                ],
            ]);

            if ($assignment->returned_date) {
                $history->push([
                    'id' => 'return-' . $assignment->id,
                    'event_type' => 'returned',
                    'event_title' => 'Returned from ' . ucfirst($assignment->assigned_to_type ?: 'Vehicle'),
                    'event_date' => $assignment->returned_date,
                    'description' => $assignment->return_remarks,
                    'vehicle' => $vehicle,
                    'details' => [
                        'assignment_code' => $assignment->code,
                        'return_condition' => $assignment->return_condition,
                    ],
                ]);
            }
        }

        $history = $history->sortBy([
            ['event_date', 'asc'],
            ['id', 'asc'],
        ])->values();

        $currentAssignments = $assignments
            ->where('status', 'Assigned')
            ->values()
            ->map(fn ($assignment) => [
                'id' => $assignment->id,
                'code' => $assignment->code,
                'assigned_date' => $assignment->assigned_date,
                'expected_return_date' => $assignment->expected_return_date,
                'position' => $assignment->position,
                'assigned_to_type' => $assignment->assigned_to_type,
                'assigned_to_id' => $assignment->assigned_to_id,
                'assigned_to_name' => $assignment->assigned_to_name,
                'field_values' => $assignment->field_values,
                'vehicle' => $assignment->vehicle ? [
                    'name' => $assignment->vehicle->name,
                    'registration_number' => $assignment->vehicle->registration_number,
                    'vehicle_type' => $assignment->vehicle->vehicle_type,
                ] : null,
            ]);

        return response()->json([
            'success' => true,
            'data' => [
                'asset' => [
                    'code' => $asset->code,
                    'name' => $asset->name,
                    'brand' => $asset->brand,
                    'model' => $asset->model,
                    'serial_number' => $asset->serial_number,
                    'purchase_date' => $asset->purchase_date,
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
