<?php

namespace Modules\AssetManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Modules\AssetManagement\Models\AssetGroup;

class AssetGroupController extends Controller
{
    public function index(Request $request)
    {
        $query = AssetGroup::query()
            ->with('subCategory:id,code,name,asset_category_id')
            ->withCount('assets')
            ->latest('id');

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%");
            });
        }

        if ($request->filled('asset_sub_category_id')) {
            $query->where('asset_sub_category_id', $request->asset_sub_category_id);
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
            'asset_sub_category_id' => ['required', 'exists:asset_sub_categories,id'],
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('asset_groups', 'name')
                    ->where(fn ($query) => $query->where('asset_sub_category_id', $request->asset_sub_category_id)),
            ],
            'description' => ['nullable', 'string'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $data['code'] = getGenerateCode(AssetGroup::class, 'code', 'AGRP');
        $data['is_active'] = $data['is_active'] ?? true;
        $data['created_by'] = auth()->id();
        $data['updated_by'] = auth()->id();

        $group = AssetGroup::create($data);

        return response()->json([
            'success' => true,
            'message' => 'Asset group created successfully.',
            'data' => $group->load('subCategory:id,code,name,asset_category_id'),
        ], 201);
    }

    public function show(AssetGroup $assetGroup)
    {
        return response()->json([
            'success' => true,
            'data' => $assetGroup->load('subCategory:id,code,name,asset_category_id')
                ->loadCount('assets'),
        ]);
    }

    public function update(Request $request, AssetGroup $assetGroup)
    {
        $data = $request->validate([
            'asset_sub_category_id' => ['required', 'exists:asset_sub_categories,id'],
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('asset_groups', 'name')
                    ->where(fn ($query) => $query->where('asset_sub_category_id', $request->asset_sub_category_id))
                    ->ignore($assetGroup->id),
            ],
            'description' => ['nullable', 'string'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $data['updated_by'] = auth()->id();

        $assetGroup->update($data);

        return response()->json([
            'success' => true,
            'message' => 'Asset group updated successfully.',
            'data' => $assetGroup->fresh()->load('subCategory:id,code,name,asset_category_id'),
        ]);
    }

    public function destroy(AssetGroup $assetGroup)
    {
        $hasAssets = DB::table('assets')
            ->where('group_id', $assetGroup->id)
            ->exists();

        if ($hasAssets) {
            return response()->json([
                'success' => false,
                'message' => 'This asset group is already in use and cannot be deleted.',
            ], 422);
        }

        $assetGroup->delete();

        return response()->json([
            'success' => true,
            'message' => 'Asset group deleted successfully.',
        ]);
    }
}