<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class ModulesServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $modules = config('modules.enabled', []);
        $path = config('modules.path', app_path('Modules'));

        foreach ($modules as $name) {
            $providerClass = "App\\Modules\\{$name}\\Providers\\{$name}ServiceProvider";
            if (class_exists($providerClass)) {
                $this->app->register($providerClass);
            }
        }
    }

    public function boot(): void
    {
        //
    }
}
