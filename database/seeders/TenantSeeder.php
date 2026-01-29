<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TenantSeeder extends Seeder
{
    public function run(): void
    {
        if (DB::table('tenants')->exists()) {
            return;
        }

        DB::table('tenants')->insert([
            'id' => Str::uuid()->toString(),
            'business_name' => 'Default Business',
            'business_type' => 'retail',
            'subscription_tier' => 'FREE',
            'phone_number' => '255700000000',
            'email' => 'admin@example.com',
            'is_active' => true,
            'offline_mode_enabled' => true,
            'sync_status' => 'synced',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
