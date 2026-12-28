<?php

namespace Modules\AssetManagement\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Modules\Admin\Models\User;

class ComponentPosition extends Model
{
    use HasFactory;

    protected $guarded = [];

    public function category()
    {
        return $this->belongsTo(AssetCategory::class, 'category_id');
    }

    public function subCategory()
    {
        return $this->belongsTo(AssetSubCategory::class, 'sub_category_id');
    }

    public function group()
    {
        return $this->belongsTo(AssetGroup::class, 'group_id');
    }

    public function asset()
    {
        return $this->belongsTo(Asset::class, 'asset_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
