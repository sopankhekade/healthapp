<?php

use App\Modules\Realtime\Http\Controllers\Api\PushTokenController;
use Illuminate\Support\Facades\Route;

$prefix = config('modules.route_prefix', 'api/v1');
$middleware = config('modules.route_middleware', ['api']);

Route::prefix($prefix)->middleware($middleware)->group(function () {
    Route::middleware(['auth:sanctum'])->group(function () {
        Route::post('push-tokens', [PushTokenController::class, 'store'])->name('push-tokens.store');
        Route::delete('push-tokens', [PushTokenController::class, 'destroy'])->name('push-tokens.destroy');
    });
});
