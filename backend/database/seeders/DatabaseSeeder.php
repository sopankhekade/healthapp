<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            \App\Modules\Auth\Database\Seeders\RolePermissionSeeder::class,
            \App\Modules\Admin\Database\Seeders\AdminRolePermissionSeeder::class,
            CitySeeder::class,
            PincodeSeeder::class,
            ServiceabilityRuleSeeder::class,
            DemoCatalogSeeder::class,
            DemoPharmacySeeder::class,
            DemoLabSeeder::class,
        ]);
    }
}
