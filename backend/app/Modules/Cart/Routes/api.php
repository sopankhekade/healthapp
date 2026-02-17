<?php

use App\Modules\Cart\Http\Controllers\Api\CartController;
use Illuminate\Support\Facades\Route;

$prefix = config('modules.route_prefix', 'api/v1');
$middleware = config('modules.route_middleware', ['api']);

Route::prefix($prefix)->middleware($middleware)->group(function () {
    Route::middleware(['auth:sanctum', 'ensure.access.token'])->group(function () {
        Route::get('cart', [CartController::class, 'show'])->name('cart.show');
        Route::post('cart/items', [CartController::class, 'addItem'])->name('cart.add');
        Route::put('cart/items/{id}', [CartController::class, 'updateItem'])->name('cart.update');
        Route::delete('cart/items/{id}', [CartController::class, 'removeItem'])->name('cart.remove');
        Route::post('cart/checkout', [CartController::class, 'checkout'])->name('cart.checkout');
    });
});
