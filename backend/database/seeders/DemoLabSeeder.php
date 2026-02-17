<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoLabSeeder extends Seeder
{
    public function run(): void
    {
        $cityId = DB::table('cities')->where('slug', 'mumbai')->value('id');
        if (! $cityId) {
            $this->command->warn('Run CitySeeder first.');
            return;
        }

        $labId = DB::table('labs')->insertGetId([
            'city_id' => $cityId,
            'name' => 'Demo Lab',
            'slug' => 'demo-lab',
            'license_number' => 'DEMO-LAB-001',
            'phone' => '+919876543211',
            'email' => 'lab@demo.healthapp.test',
            'address_line' => '456 Lab Avenue, Mumbai',
            'status' => 'approved',
            'approved_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $pincodeIds = DB::table('pincodes')->where('city_id', $cityId)->pluck('id');
        foreach ($pincodeIds as $pincodeId) {
            DB::table('lab_coverage_pincodes')->insert([
                'lab_id' => $labId,
                'pincode_id' => $pincodeId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        DB::table('lab_sla')->insert([
            'lab_id' => $labId,
            'report_tat_hours' => 48,
            'home_collection_sla_hours' => 24,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('lab_tests')->insert([
            'lab_id' => $labId,
            'name' => 'Complete Blood Count (CBC)',
            'code' => 'CBC',
            'description' => 'Demo lab test.',
            'price' => 299.00,
            'tat_hours' => 24,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
