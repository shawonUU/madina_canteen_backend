<?php

use Illuminate\Support\Facades\Route;
use Modules\AssetManagement\Http\Controllers\AssetController;
Route::get('asset-tracking/{token}',[AssetController::class, 'publicTracking']);

Route::middleware(['auth', 'verified'])->group(function () {
   
});
