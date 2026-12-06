<?php

use Illuminate\Support\Facades\Route;
use Modules\AssetManagement\Http\Controllers\AssetController;
use Modules\AssetManagement\Http\Controllers\VehicleListController;
use Modules\AssetManagement\Http\Controllers\AssetAssignmentController;
use Modules\AssetManagement\Http\Controllers\AssetReturnController;
use Modules\AssetManagement\Http\Controllers\AssetCategoryController;
use Modules\AssetManagement\Http\Controllers\AssignmentTypeController;

Route::get('asset-tracking/{token}', [AssetController::class, 'publicTracking']);

Route::prefix('asset-management')->group(function () {
    Route::apiResource('assets', AssetController::class);
    Route::apiResource('asset-categories', AssetCategoryController::class)->except(['show']);
    Route::get('assignment-types', [AssignmentTypeController::class, 'index']);
    Route::put('assignment-types/{assignmentType}', [AssignmentTypeController::class, 'update']);
    Route::get('assets/{asset}/barcode', [AssetController::class, 'barcode']);
    Route::get('assets/{asset}/qr-code', [AssetController::class, 'qrCode']);

    Route::apiResource('vehicle-lists', VehicleListController::class);

    Route::get('asset-assignments', [AssetAssignmentController::class, 'index']);
    Route::post('asset-assignments', [AssetAssignmentController::class, 'store']);
    Route::get('asset-assignments/{assetAssignment}', [AssetAssignmentController::class, 'show']);

    Route::get('asset-returns', [AssetReturnController::class, 'index']);
    Route::post('asset-returns', [AssetReturnController::class, 'store']);
});
