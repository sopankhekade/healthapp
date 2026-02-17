<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PincodeSeeder extends Seeder
{
    public function run(): void
    {
        $cityId = DB::table('cities')->where('slug', 'mumbai')->value('id');
        if (! $cityId) {
            return;
        }

        $pincodes = [
            ['pincode' => '400001', 'area' => 'Fort'],
            ['pincode' => '400002', 'area' => 'Dongri'],
            ['pincode' => '400003', 'area' => 'Malabar Hill'],
            ['pincode' => '400004', 'area' => 'Grant Road'],
            ['pincode' => '400005', 'area' => 'Bandra West'],
        ];

        foreach ($pincodes as $p) {
            DB::table('pincodes')->insert([
                'city_id' => $cityId,
                'pincode' => $p['pincode'],
                'area' => $p['area'],
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
