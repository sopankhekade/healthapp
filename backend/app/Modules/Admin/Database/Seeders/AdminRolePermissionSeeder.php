<?php

namespace App\Modules\Admin\Database\Seeders;

use App\Modules\Auth\Models\Permission;
use App\Modules\Auth\Models\Role;
use Illuminate\Database\Seeder;

/**
 * Admin RBAC: permissions and admin/support roles.
 * Run after RolePermissionSeeder (or merge into it).
 */
class AdminRolePermissionSeeder extends Seeder
{
    public const PERMISSION_SLUGS = [
        'admin.serviceability',
        'admin.pharmacies',
        'admin.labs',
        'admin.inventory',
        'admin.orders',
        'admin.coupons',
        'admin.audit',
        'admin.any', // super-admin: all of the above
    ];

    public function run(): void
    {
        foreach (self::PERMISSION_SLUGS as $slug) {
            Permission::query()->firstOrCreate(
                ['slug' => $slug],
                ['name' => $slug, 'description' => null]
            );
        }

        $admin = Role::query()->firstOrCreate(
            ['slug' => 'admin'],
            ['name' => 'Admin', 'description' => 'Administrator']
        );
        $admin->permissions()->syncWithoutDetaching(Permission::query()->whereIn('slug', self::PERMISSION_SLUGS)->pluck('id'));

        $support = Role::query()->firstOrCreate(
            ['slug' => 'support'],
            ['name' => 'Support', 'description' => 'Support agent']
        );
        $support->permissions()->sync(
            Permission::query()->whereIn('slug', ['admin.orders', 'admin.audit'])->pluck('id')
        );
    }
}
