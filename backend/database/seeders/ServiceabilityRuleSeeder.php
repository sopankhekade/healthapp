<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ServiceabilityRuleSeeder extends Seeder
{
    public function run(): void
    {
        $cityId = DB::table('cities')->where('slug', 'mumbai')->value('id');
        if (! $cityId) {
            return;
        }

        DB::table('serviceability_rules')->insert([
            'city_id' => $cityId,
            'pincode_id' => null,
            'rule_type' => 'delivery',
            'config' => json_encode(['min_order' => 99, 'delivery_days' => 2]),
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
