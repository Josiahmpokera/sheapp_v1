<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PaymentMethodsSeeder extends Seeder
{
    /**
     * Seed default payment methods for a tenant.
     * Call this when creating a new tenant so customers can choose "Cash" or other methods when paying.
     */
    public function run(?string $tenantId = null): void
    {
        if (! $tenantId) {
            $tenant = DB::table('tenants')->first();
            $tenantId = $tenant?->id;
        }

        if (! $tenantId) {
            $this->command?->warn('No tenant found. Create a tenant first, then run: PaymentMethodsSeeder for that tenant.');
            return;
        }

        $methods = [
            [
                'id' => Str::uuid()->toString(),
                'tenant_id' => $tenantId,
                'method_name' => 'Cash',
                'method_type' => 'cash',
                'provider' => null,
                'is_active' => true,
                'requires_online' => false,
                'account_number' => null,
                'api_credentials' => null,
                'commission_rate' => 0,
                'created_at' => now(),
            ],
            [
                'id' => Str::uuid()->toString(),
                'tenant_id' => $tenantId,
                'method_name' => 'M-Pesa',
                'method_type' => 'mobile_money',
                'provider' => 'M-Pesa',
                'is_active' => true,
                'requires_online' => true,
                'account_number' => null,
                'api_credentials' => null,
                'commission_rate' => 0,
                'created_at' => now(),
            ],
            [
                'id' => Str::uuid()->toString(),
                'tenant_id' => $tenantId,
                'method_name' => 'Airtel Money',
                'method_type' => 'mobile_money',
                'provider' => 'Airtel Money',
                'is_active' => true,
                'requires_online' => true,
                'account_number' => null,
                'api_credentials' => null,
                'commission_rate' => 0,
                'created_at' => now(),
            ],
        ];

        foreach ($methods as $row) {
            DB::table('payment_methods')->updateOrInsert(
                [
                    'tenant_id' => $row['tenant_id'],
                    'method_type' => $row['method_type'],
                    'method_name' => $row['method_name'],
                ],
                $row
            );
        }
    }
}
