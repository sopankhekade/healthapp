<?php

use App\Modules\Labs\Http\Controllers\Api\LabBookingController;
use App\Modules\Labs\Http\Controllers\Api\LabBrowseController;
use App\Modules\Labs\Http\Controllers\Api\LabReportController;
use App\Modules\Labs\Http\Controllers\Api\PhleboAssignmentController;
use Illuminate\Support\Facades\Route;

$prefix = config('modules.route_prefix', 'api/v1');
$middleware = config('modules.route_middleware', ['api']);

Route::prefix($prefix)->middleware($middleware)->group(function () {
    // Public / browse
    Route::get('labs', [LabBrowseController::class, 'index'])->name('labs.index');
    Route::get('labs/{labId}/tests', [LabBrowseController::class, 'tests'])->name('labs.tests');
    Route::get('labs/{labId}/packages', [LabBrowseController::class, 'packages'])->name('labs.packages');
    Route::get('labs/{labId}/slots', [LabBrowseController::class, 'slots'])->name('labs.slots');

    Route::middleware(['auth:sanctum'])->group(function () {
        Route::get('lab-bookings', [LabBookingController::class, 'index'])->name('lab-bookings.index');
        Route::post('lab-bookings', [LabBookingController::class, 'store'])->name('lab-bookings.store');
        Route::get('lab-reports/{id}/access', [LabReportController::class, 'access'])->name('lab-reports.access');
    });

    Route::middleware(['auth:sanctum', 'ensure.access.token', 'staff'])->group(function () {
        Route::post('phlebo-assignments', [PhleboAssignmentController::class, 'assign'])->name('phlebo-assignments.assign');
        Route::post('phlebo-assignments/{id}/complete', [PhleboAssignmentController::class, 'complete'])->name('phlebo-assignments.complete');
        Route::post('phlebo-assignments/{id}/cancel', [PhleboAssignmentController::class, 'cancel'])->name('phlebo-assignments.cancel');
        Route::post('lab-reports/upload', [LabReportController::class, 'upload'])->name('lab-reports.upload');
    });
});
