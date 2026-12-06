<?php

namespace Modules\AssetManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Modules\AssetManagement\Models\AssetCategory;

class AssetCategoryController extends Controller
{
    public function index(Request $request)
    {
        $query = AssetCategory::query()->withCount('assets');
        $query->when($request->search, function ($q, $search) {
            $q->where(fn ($sub) => $sub->where('name', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%"));
        });
        $query->when($request->boolean('active_only'), fn ($q) => $q->where('is_active', true));
        return response()->json($query->latest()->paginate($request->integer('per_page', 100)));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:150|unique:asset_categories,name',
            'code' => 'required|string|max:50|unique:asset_categories,code',
            'description' => 'nullable|string',
            'is_active' => 'sometimes|boolean',
        ]);
        $data['created_by'] = auth()->id();
        return response()->json(['message' => 'Category created successfully.', 'data' => AssetCategory::create($data)], 201);
    }

    public function update(Request $request, AssetCategory $assetCategory)
    {
        $data = $request->validate([
            'name' => ['sometimes','required','string','max:150',Rule::unique('asset_categories','name')->ignore($assetCategory->id)],
            'code' => ['sometimes','required','string','max:50',Rule::unique('asset_categories','code')->ignore($assetCategory->id)],
            'description' => 'nullable|string',
            'is_active' => 'sometimes|boolean',
        ]);
        $data['updated_by'] = auth()->id();
        $assetCategory->update($data);
        return response()->json(['message' => 'Category updated successfully.', 'data' => $assetCategory->fresh()]);
    }

    public function destroy(AssetCategory $assetCategory)
    {
        if ($assetCategory->assets()->exists()) {
            return response()->json(['message' => 'This category is used by assets and cannot be deleted.'], 422);
        }
        $assetCategory->delete();
        return response()->json(['message' => 'Category deleted successfully.']);
    }
}
