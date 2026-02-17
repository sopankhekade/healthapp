<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoPharmacySeeder extends Seeder
{
    public function run(): void
    {
        $cityId = DB::table('cities')->where('slug', 'mumbai')->value('id');
        if (! $cityId) {
            $this->command->warn('Run CitySeeder first.');
            return;
        }

        $pharmacyId = DB::table('pharmacies')->insertGetId([
            'city_id' => $cityId,
            'name' => 'Demo Pharmacy',
            'slug' => 'demo-pharmacy',
            'license_number' => 'DEMO-LIC-001',
            'phone' => '+919876543210',
            'email' => 'pharmacy@demo.healthapp.test',
            'address_line' => '123 Demo Street, Mumbai',
            'status' => 'approved',
            'approved_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $pincodeIds = DB::table('pincodes')->where('city_id', $cityId)->pluck('id');
        foreach ($pincodeIds as $pincodeId) {
            DB::table('pharmacy_coverage_pincodes')->insert([
                'pharmacy_id' => $pharmacyId,
                'pincode_id' => $pincodeId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        DB::table('pharmacy_sla')->insert([
            'pharmacy_id' => $pharmacyId,
            'fulfillment_hours' => 24,
            'delivery_sla_hours' => 48,
            'min_order_amount' => 99,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $productId = DB::table('products')->where('slug', 'paracetamol-500mg-tablets')->value('id');
        if ($productId) {
            DB::table('pharmacy_inventory_batches')->insert([
                'pharmacy_id' => $pharmacyId,
                'product_id' => $productId,
                'batch_no' => 'BATCH001',
                'expiry_date' => now()->addYear(),
                'qty' => 100,
                'mrp' => 50.00,
                'sale_price' => 45.00,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
