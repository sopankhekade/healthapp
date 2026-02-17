<?php

use App\Modules\Admin\Http\Controllers\Api\AuditLogController;
use App\Modules\Admin\Http\Controllers\Api\CouponController;
use App\Modules\Admin\Http\Controllers\Api\InventoryController;
use App\Modules\Admin\Http\Controllers\Api\OrderManagementController;
use App\Modules\Admin\Http\Controllers\Api\PartnerController;
use App\Modules\Admin\Http\Controllers\Api\ServiceabilityController;
use Illuminate\Support\Facades\Route;

$prefix = config('modules.route_prefix', 'api/v1');
$middleware = config('modules.route_middleware', ['api']);

Route::prefix($prefix)->middleware($middleware)->group(function () {
    Route::prefix('admin')->middleware(['auth:sanctum', 'ensure.access.token'])->group(function () {
        Route::get('serviceability', [ServiceabilityController::class, 'index'])->middleware('admin.permission:admin.serviceability,admin.any');
        Route::post('serviceability', [ServiceabilityController::class, 'store'])->middleware('admin.permission:admin.serviceability,admin.any');
        Route::put('serviceability/{id}', [ServiceabilityController::class, 'update'])->middleware('admin.permission:admin.serviceability,admin.any');
        Route::delete('serviceability/{id}', [ServiceabilityController::class, 'destroy'])->middleware('admin.permission:admin.serviceability,admin.any');
        Route::get('serviceability/cities', [ServiceabilityController::class, 'cities'])->middleware('admin.permission:admin.serviceability,admin.any');
        Route::get('serviceability/pincodes', [ServiceabilityController::class, 'pincodes'])->middleware('admin.permission:admin.serviceability,admin.any');

        Route::get('pharmacies', [PartnerController::class, 'listPharmacies'])->middleware('admin.permission:admin.pharmacies,admin.any');
        Route::put('pharmacies/{id}/status', [PartnerController::class, 'updatePharmacyStatus'])->middleware('admin.permission:admin.pharmacies,admin.any');
        Route::get('labs', [PartnerController::class, 'listLabs'])->middleware('admin.permission:admin.labs,admin.any');
        Route::put('labs/{id}/status', [PartnerController::class, 'updateLabStatus'])->middleware('admin.permission:admin.labs,admin.any');

        Route::post('inventory/upload', [InventoryController::class, 'upload'])->middleware('admin.permission:admin.inventory,admin.any');
        Route::put('inventory/batches/{id}', [InventoryController::class, 'updateBatch'])->middleware('admin.permission:admin.inventory,admin.any');

        Route::post('orders/{id}/cancel', [OrderManagementController::class, 'cancel'])->middleware('admin.permission:admin.orders,admin.any');
        Route::post('orders/{id}/refund', [OrderManagementController::class, 'refund'])->middleware('admin.permission:admin.orders,admin.any');
        Route::post('orders/{orderId}/assign-partner', [OrderManagementController::class, 'assignPartner'])->middleware('admin.permission:admin.orders,admin.any');

        Route::get('coupons', [CouponController::class, 'index'])->middleware('admin.permission:admin.coupons,admin.any');
        Route::post('coupons', [CouponController::class, 'store'])->middleware('admin.permission:admin.coupons,admin.any');
        Route::put('coupons/{id}', [CouponController::class, 'update'])->middleware('admin.permission:admin.coupons,admin.any');
        Route::delete('coupons/{id}', [CouponController::class, 'destroy'])->middleware('admin.permission:admin.coupons,admin.any');

        Route::get('audit-logs', [AuditLogController::class, 'index'])->middleware('admin.permission:admin.audit,admin.any');
    });
});
