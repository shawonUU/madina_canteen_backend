<?php

namespace Modules\AssetManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Modules\AssetManagement\Models\AssetSubCategory;

class AssetSubCategoryController extends Controller
{
    public function index(Request $request)
    {
        $query = AssetSubCategory::query()
            ->with('category:id,code,name')
            ->withCount('groups')
            ->latest('id');

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%");
            });
        }

        if ($request->filled('asset_category_id')) {
            $query->where('asset_category_id', $request->asset_category_id);
        }

        if ($request->has('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        return response()->json([
            'success' => true,
            'data' => $query->paginate($request->integer('per_page', 15)),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'asset_category_id' => ['required', 'exists:asset_categories,id'],
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('asset_sub_categories', 'name')
                    ->where(fn ($query) => $query->where('asset_category_id', $request->asset_category_id)),
            ],
            'description' => ['nullable', 'string'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $data['code'] = getGenerateCode(AssetSubCategory::class, 'code', 'ASUB');
        $data['is_active'] = $data['is_active'] ?? true;
        $data['created_by'] = auth()->id();
        $data['updated_by'] = auth()->id();

        $subCategory = AssetSubCategory::create($data);

        return response()->json([
            'success' => true,
            'message' => 'Asset sub category created successfully.',
            'data' => $subCategory->load('category:id,code,name'),
        ], 201);
    }

    public function show(AssetSubCategory $assetSubCategory)
    {
        return response()->json([
            'success' => true,
            'data' => $assetSubCategory->load('category:id,code,name')->loadCount('groups'),
        ]);
    }

    public function update(Request $request, AssetSubCategory $assetSubCategory)
    {
        $data = $request->validate([
            'asset_category_id' => ['required', 'exists:asset_categories,id'],
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('asset_sub_categories', 'name')
                    ->where(fn ($query) => $query->where('asset_category_id', $request->asset_category_id))
                    ->ignore($assetSubCategory->id),
            ],
            'description' => ['nullable', 'string'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $data['updated_by'] = auth()->id();

        $assetSubCategory->update($data);

        return response()->json([
            'success' => true,
            'message' => 'Asset sub category updated successfully.',
            'data' => $assetSubCategory->fresh()->load('category:id,code,name'),
        ]);
    }

    public function destroy(AssetSubCategory $assetSubCategory)
    {
        $hasGroups = DB::table('asset_groups')
            ->where('asset_sub_category_id', $assetSubCategory->id)
            ->exists();

        $hasAssets = DB::table('assets')
            ->where('sub_category_id', $assetSubCategory->id)
            ->exists();

        if ($hasGroups || $hasAssets) {
            return response()->json([
                'success' => false,
                'message' => 'This sub category is already in use and cannot be deleted.',
            ], 422);
        }

        $assetSubCategory->delete();

        return response()->json([
            'success' => true,
            'message' => 'Asset sub category deleted successfully.',
        ]);
    }
}