<?php

use App\Modules\Orders\Http\Controllers\Api\OrderController;
use Illuminate\Support\Facades\Route;

$prefix = config('modules.route_prefix', 'api/v1');
$middleware = config('modules.route_middleware', ['api']);

Route::prefix($prefix)->middleware($middleware)->group(function () {
    Route::middleware(['auth:sanctum', 'ensure.access.token'])->group(function () {
        Route::get('orders', [OrderController::class, 'index'])->name('orders.index');
        Route::get('orders/{idOrNumber}', [OrderController::class, 'show'])->name('orders.show');
        Route::post('orders/{id}/transition', [OrderController::class, 'transition'])->name('orders.transition');
    });
});
