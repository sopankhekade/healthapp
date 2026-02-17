<?php

namespace App\Modules\Auth\Database\Seeders;

use App\Modules\Auth\Models\Permission;
use App\Modules\Auth\Models\Role;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $admin = Role::query()->firstOrCreate(
            ['slug' => 'admin'],
            ['name' => 'Admin', 'description' => 'Administrator']
        );

        $customer = Role::query()->firstOrCreate(
            ['slug' => 'customer'],
            ['name' => 'Customer', 'description' => 'Customer']
        );

        foreach (['orders.view', 'prescription.access', 'admin'] as $slug) {
            Permission::query()->firstOrCreate(
                ['slug' => $slug],
                ['name' => ucfirst(str_replace('.', ' ', $slug)), 'description' => null]
            );
        }

        $admin->permissions()->sync(Permission::query()->pluck('id'));
    }
}
