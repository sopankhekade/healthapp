<?php

use App\Modules\Auth\Http\Controllers\Api\AuthController;
use App\Modules\Auth\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

$prefix = config('modules.route_prefix', 'api/v1');
$middleware = config('modules.route_middleware', ['api']);

Route::prefix($prefix)->middleware($middleware)->group(function () {
    Route::post('auth/register', [AuthController::class, 'register'])->name('auth.register');
    Route::post('auth/login', [AuthController::class, 'login'])->name('auth.login');

    Route::post('auth/otp/send', [AuthController::class, 'sendOtp'])->name('auth.otp.send');
    Route::post('auth/otp/verify', [AuthController::class, 'verifyOtp'])->name('auth.otp.verify');
    Route::post('auth/refresh', [AuthController::class, 'refresh'])->name('auth.refresh');

    Route::middleware(['auth:sanctum', 'ensure.access.token'])->group(function () {
        Route::post('auth/logout', [AuthController::class, 'logout'])->name('auth.logout');
        Route::get('users/me', [UserController::class, 'show'])->name('users.me');

        Route::middleware('role:admin')->prefix('admin')->group(function () {
            Route::get('me', [UserController::class, 'show'])->name('admin.me');
        });

        Route::middleware('staff')->get('staff/me', [UserController::class, 'show'])->name('staff.me');
        Route::middleware('vendor')->get('vendor/me', [UserController::class, 'show'])->name('vendor.me');
    });
});
