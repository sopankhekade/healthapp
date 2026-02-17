<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->api(prepend: [
            \Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful::class,
        ]);
        $middleware->alias([
            'ensure.access.token' => \App\Modules\Auth\Http\Middleware\EnsureAccessToken::class,
            'role' => \App\Modules\Auth\Http\Middleware\EnsureRole::class,
            'staff' => \App\Modules\Auth\Http\Middleware\EnsureStaff::class,
            'vendor' => \App\Modules\Auth\Http\Middleware\EnsureVendor::class,
            'audit' => \App\Http\Middleware\AuditLog::class,
            'admin.permission' => \App\Modules\Admin\Http\Middleware\EnsureAdminPermission::class,
        ]);
        $middleware->appendToGroup('api', [
            \App\Http\Middleware\AuditLog::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
