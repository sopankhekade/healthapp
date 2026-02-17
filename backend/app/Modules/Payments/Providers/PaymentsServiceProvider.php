<?php

namespace App\Modules\Payments\Providers;

use App\Modules\Payments\Services\CreateRazorpayOrderService;
use App\Modules\Payments\Services\LedgerService;
use App\Modules\Payments\Services\RazorpayClient;
use App\Modules\Payments\Services\RefundService;
use App\Modules\Payments\Services\WebhookHandlerService;
use Illuminate\Support\ServiceProvider;

class PaymentsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(RazorpayClient::class);
        $this->app->singleton(CreateRazorpayOrderService::class);
        $this->app->singleton(LedgerService::class);
        $this->app->singleton(WebhookHandlerService::class);
        $this->app->singleton(RefundService::class);
    }

    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__ . '/../Routes/api.php');
    }
}
