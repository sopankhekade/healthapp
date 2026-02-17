<?php

namespace App\Modules\Catalog\Providers;

use App\Modules\Catalog\Contracts\CatalogSearchInterface;
use App\Modules\Catalog\Services\CatalogService;
use App\Modules\Catalog\Services\PostgresCatalogSearch;
use Illuminate\Support\ServiceProvider;

class CatalogServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(CatalogSearchInterface::class, function () {
            $driver = config('catalog.search.driver', 'postgres');
            return match ($driver) {
                'postgres' => $this->app->make(PostgresCatalogSearch::class),
                default => $this->app->make(PostgresCatalogSearch::class),
            };
        });

        $this->app->singleton(CatalogService::class, function () {
            return new CatalogService($this->app->make(CatalogSearchInterface::class));
        });
    }

    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__ . '/../Routes/api.php');
    }
}
