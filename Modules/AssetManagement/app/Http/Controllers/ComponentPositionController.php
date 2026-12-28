<?php

namespace Modules\AssetManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Modules\AssetManagement\Models\ComponentPosition;
use Modules\AssetManagement\Models\AssetCategory;
use Modules\AssetManagement\Models\AssetSubCategory;
use Modules\AssetManagement\Models\AssetGroup;
use Modules\AssetManagement\Models\Asset;

class ComponentPositionController extends Controller
{
    public function index(Request $request)
    {
        $query = ComponentPosition::with([
            'category:id,name',
            'subCategory:id,name',
            'group:id,name',
            'asset:id,name'
        ]);

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->filled('sub_category_id')) {
            $query->where('sub_category_id', $request->sub_category_id);
        }

        if ($request->filled('group_id')) {
            $query->where('group_id', $request->group_id);
        }

        if ($request->filled('asset_id')) {
            $query->where('asset_id', $request->asset_id);
        }

        $perPage = $request->input('per_page', 10);

        return response()->json([
            'success' => true,
            'data' => $query->latest()->paginate($perPage),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category_id' => ['nullable', 'exists:asset_categories,id'],
            'sub_category_id' => ['nullable', 'exists:asset_sub_categories,id'],
            'group_id' => ['nullable', 'exists:asset_groups,id'],
            'asset_id' => ['nullable', 'exists:assets,id'],
        ]);

        $validated['code'] = getGenerateCode(
            ComponentPosition::class,
            'code',
            'ACP'
        );

        $validated['created_by'] = auth()->id();

        $componentPosition = ComponentPosition::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Component position created successfully.',
            'data' => $componentPosition->load([
                'category:id,name',
                'subCategory:id,name',
                'group:id,name',
                'asset:id,name'
            ]),
        ], 201);
    }

    public function show(ComponentPosition $componentPosition)
    {
        return response()->json([
            'success' => true,
            'data' => $componentPosition->load([
                'category:id,name',
                'subCategory:id,name',
                'group:id,name',
                'asset:id,name'
            ]),
        ]);
    }

    public function update(Request $request, ComponentPosition $componentPosition)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category_id' => ['nullable', 'exists:asset_categories,id'],
            'sub_category_id' => ['nullable', 'exists:asset_sub_categories,id'],
            'group_id' => ['nullable', 'exists:asset_groups,id'],
            'asset_id' => ['nullable', 'exists:assets,id'],
        ]);

        $validated['updated_by'] = auth()->id();

        $componentPosition->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Component position updated successfully.',
            'data' => $componentPosition->fresh()->load([
                'category:id,name',
                'subCategory:id,name',
                'group:id,name',
                'asset:id,name'
            ]),
        ]);
    }

    public function destroy(ComponentPosition $componentPosition)
    {
        $componentPosition->delete();

        return response()->json([
            'success' => true,
            'message' => 'Component position deleted successfully.',
        ]);
    }
}
