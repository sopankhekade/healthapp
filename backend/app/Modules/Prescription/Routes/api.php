<?php

use App\Modules\Prescription\Http\Controllers\Api\PrescriptionController;
use App\Modules\Prescription\Http\Controllers\Api\RxReviewController;
use Illuminate\Support\Facades\Route;

$prefix = config('modules.route_prefix', 'api/v1');
$middleware = config('modules.route_middleware', ['api']);

Route::prefix($prefix)->middleware($middleware)->group(function () {
    Route::middleware(['auth:sanctum'])->group(function () {
        Route::post('prescriptions/upload', [PrescriptionController::class, 'upload'])->name('prescriptions.upload');
        Route::get('prescriptions/{id}/access', [PrescriptionController::class, 'access'])->name('prescriptions.access');
    });

    Route::middleware(['auth:sanctum', 'ensure.access.token', 'staff'])->group(function () {
        Route::get('rx-review-requests', [RxReviewController::class, 'index'])->name('rx-review-requests.index');
        Route::get('rx-review-requests/{id}/preview', [RxReviewController::class, 'preview'])->name('rx-review-requests.preview');
        Route::post('rx-review-requests/{id}/approve', [RxReviewController::class, 'approve'])->name('rx-review-requests.approve');
        Route::post('rx-review-requests/{id}/reject', [RxReviewController::class, 'reject'])->name('rx-review-requests.reject');
        Route::post('rx-review-requests/{id}/request-reupload', [RxReviewController::class, 'requestReupload'])->name('rx-review-requests.request-reupload');
    });
});
