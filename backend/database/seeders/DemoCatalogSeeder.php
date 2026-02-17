<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $catId = DB::table('categories')->insertGetId([
            'parent_id' => null,
            'name' => 'Medicines',
            'slug' => 'medicines',
            'sort_order' => 0,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $brandId = DB::table('brands')->insertGetId([
            'name' => 'Demo Brand',
            'slug' => 'demo-brand',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('products')->insert([
            'category_id' => $catId,
            'brand_id' => $brandId,
            'salt_id' => null,
            'name' => 'Paracetamol 500mg Tablets',
            'slug' => 'paracetamol-500mg-tablets',
            'sku' => 'DEMO-PAR-500',
            'description' => 'Demo product for testing.',
            'form' => 'tablet',
            'pack_size' => '15 tablets',
            'prescription_required' => false,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
