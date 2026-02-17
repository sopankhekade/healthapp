<?php

use App\Modules\Payments\Http\Controllers\Api\PaymentController;
use App\Modules\Payments\Http\Controllers\Api\RazorpayWebhookController;
use Illuminate\Support\Facades\Route;

$prefix = config('modules.route_prefix', 'api/v1');
$middleware = config('modules.route_middleware', ['api']);

Route::prefix($prefix)->middleware($middleware)->group(function () {
    Route::post('webhooks/razorpay', RazorpayWebhookController::class)->name('webhooks.razorpay');

    Route::middleware(['auth:sanctum', 'ensure.access.token'])->group(function () {
        Route::post('payments/create-order', [PaymentController::class, 'createOrder'])->name('payments.create-order');
        Route::post('payments/verify', [PaymentController::class, 'verify'])->name('payments.verify');
        Route::post('payments/{paymentId}/refunds', [PaymentController::class, 'createRefund'])->name('payments.refunds');
    });
});
