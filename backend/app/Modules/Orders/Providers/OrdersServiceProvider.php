<?php

namespace App\Modules\Orders\Providers;

use App\Modules\Orders\Contracts\OrderRoutingInterface;
use App\Modules\Orders\Services\InventoryReservationService;
use App\Modules\Orders\Services\PlaceOrderService;
use App\Modules\Orders\Services\SinglePharmacyOrderRouting;
use Illuminate\Support\ServiceProvider;

class OrdersServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(OrderRoutingInterface::class, SinglePharmacyOrderRouting::class);
        $this->app->singleton(InventoryReservationService::class);
        $this->app->singleton(PlaceOrderService::class, function () {
            return new PlaceOrderService(
                $this->app->make(OrderRoutingInterface::class),
                $this->app->make(InventoryReservationService::class)
            );
        });
    }

    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__ . '/../Routes/api.php');
    }
}
