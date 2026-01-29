<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SubscriptionPlansSeeder extends Seeder
{
    public function run(): void
    {
        $plans = [
            [
                'id' => \Illuminate\Support\Str::uuid()->toString(),
                'plan_name' => 'FREE',
                'plan_code' => 'free',
                'monthly_price' => 0,
                'transaction_fee_percent' => 0.5,
                'max_stores' => 1,
                'max_products' => 100,
                'max_users' => 2,
                'features' => json_encode(['offline_mode' => true, 'basic_reports' => true, 'mobile_money' => true]),
                'is_active' => true,
                'created_at' => now(),
            ],
            [
                'id' => \Illuminate\Support\Str::uuid()->toString(),
                'plan_name' => 'PREMIUM',
                'plan_code' => 'premium',
                'monthly_price' => 15000,
                'transaction_fee_percent' => 0,
                'max_stores' => 3,
                'max_products' => 1000,
                'max_users' => 5,
                'features' => json_encode(['offline_mode' => true, 'advanced_reports' => true, 'mobile_money' => true, 'voice_commands' => true, 'predictive_inventory' => true]),
                'is_active' => true,
                'created_at' => now(),
            ],
            [
                'id' => \Illuminate\Support\Str::uuid()->toString(),
                'plan_name' => 'ENTERPRISE',
                'plan_code' => 'enterprise',
                'monthly_price' => 50000,
                'transaction_fee_percent' => 0,
                'max_stores' => 999,
                'max_products' => 99999,
                'max_users' => 50,
                'features' => json_encode(['offline_mode' => true, 'advanced_reports' => true, 'mobile_money' => true, 'voice_commands' => true, 'predictive_inventory' => true, 'api_access' => true, 'white_label' => true]),
                'is_active' => true,
                'created_at' => now(),
            ],
        ];

        foreach ($plans as $plan) {
            DB::table('subscription_plans')->updateOrInsert(
                ['plan_code' => $plan['plan_code']],
                $plan
            );
        }
    }
}
