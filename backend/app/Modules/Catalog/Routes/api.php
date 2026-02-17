<?php

use App\Modules\Catalog\Http\Controllers\Api\CategoryController;
use App\Modules\Catalog\Http\Controllers\Api\ProductController;
use Illuminate\Support\Facades\Route;

$prefix = config('modules.route_prefix', 'api/v1');
$middleware = config('modules.route_middleware', ['api']);

Route::prefix($prefix)->middleware($middleware)->group(function () {
    Route::get('catalog/categories/tree', [CategoryController::class, 'tree'])->name('catalog.categories.tree');
    Route::get('catalog/products', [ProductController::class, 'index'])->name('catalog.products.index');
    Route::get('catalog/products/{slugOrId}', [ProductController::class, 'show'])->name('catalog.products.show');
    Route::get('catalog/products/{slugOrId}/substitutes', [ProductController::class, 'substitutes'])->name('catalog.products.substitutes');
});
