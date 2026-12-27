<?php

namespace Modules\AssetManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Modules\AssetManagement\Models\AssetCategory;

class AssetCategoryController extends Controller
{
    public function index(Request $request)
    {
        $query = AssetCategory::query()
            ->withCount('subCategories')
            ->latest('id');

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%");
            });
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
            'name' => ['required', 'string', 'max:255', 'unique:asset_categories,name'],
            'description' => ['nullable', 'string'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $data['code'] = getGenerateCode(AssetCategory::class, 'code', 'ACAT');
        $data['is_active'] = $data['is_active'] ?? true;
        $data['created_by'] = auth()->id();
        $data['updated_by'] = auth()->id();

        $category = AssetCategory::create($data);

        return response()->json([
            'success' => true,
            'message' => 'Asset category created successfully.',
            'data' => $category,
        ], 201);
    }

    public function show(AssetCategory $assetCategory)
    {
        return response()->json([
            'success' => true,
            'data' => $assetCategory->loadCount('subCategories'),
        ]);
    }

    public function update(Request $request, AssetCategory $assetCategory)
    {
        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('asset_categories', 'name')->ignore($assetCategory->id),
            ],
            'description' => ['nullable', 'string'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $data['updated_by'] = auth()->id();

        $assetCategory->update($data);

        return response()->json([
            'success' => true,
            'message' => 'Asset category updated successfully.',
            'data' => $assetCategory->fresh(),
        ]);
    }

    public function destroy(AssetCategory $assetCategory)
    {
        $hasSubCategories = DB::table('asset_sub_categories')
            ->where('asset_category_id', $assetCategory->id)
            ->exists();

        $hasAssets = DB::table('assets')
            ->where('category_id', $assetCategory->id)
            ->exists();

        if ($hasSubCategories || $hasAssets) {
            return response()->json([
                'success' => false,
                'message' => 'This category is already in use and cannot be deleted.',
            ], 422);
        }

        $assetCategory->delete();

        return response()->json([
            'success' => true,
            'message' => 'Asset category deleted successfully.',
        ]);
    }
}