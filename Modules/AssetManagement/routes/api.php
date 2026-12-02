<?php

use Illuminate\Support\Facades\Route;
use Modules\AssetManagement\Http\Controllers\AssetController;
use Modules\AssetManagement\Http\Controllers\VehicleListController;
use Modules\AssetManagement\Http\Controllers\AssetAssignmentController;
use Modules\AssetManagement\Http\Controllers\AssetReturnController;

Route::get('asset-tracking/{token}', [AssetController::class, 'publicTracking']);

Route::prefix('asset-management')->group(function () {
    Route::apiResource('assets', AssetController::class);
    Route::get('assets/{asset}/barcode', [AssetController::class, 'barcode']);
    Route::get('assets/{asset}/qr-code', [AssetController::class, 'qrCode']);

    Route::apiResource('vehicle-lists', VehicleListController::class);

    Route::get('asset-assignments', [AssetAssignmentController::class, 'index']);
    Route::post('asset-assignments', [AssetAssignmentController::class, 'store']);
    Route::get('asset-assignments/{assetAssignment}', [AssetAssignmentController::class, 'show']);

    Route::get('asset-returns', [AssetReturnController::class, 'index']);
    Route::post('asset-returns', [AssetReturnController::class, 'store']);
});
