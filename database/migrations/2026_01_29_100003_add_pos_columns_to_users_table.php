<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignUuid('tenant_id')->nullable()->after('id')->constrained('tenants')->nullOnDelete();
            $table->foreignUuid('store_id')->nullable()->after('tenant_id')->constrained('stores')->nullOnDelete();
            $table->string('username', 100)->nullable()->unique();
            $table->string('phone_number', 20)->nullable()->unique();
            $table->string('full_name')->nullable();
            $table->string('role', 50)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_login_at')->nullable();
            $table->string('pin_code', 10)->nullable();
            $table->boolean('biometric_enabled')->default(false);
        });

    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['tenant_id']);
            $table->dropForeign(['store_id']);
            $table->dropColumn([
                'tenant_id', 'store_id', 'username', 'phone_number',
                'full_name', 'role', 'is_active', 'last_login_at',
                'pin_code', 'biometric_enabled',
            ]);
        });
    }
};

// Note: POS schema uses password_hash; Laravel auth uses 'password'. Column kept as 'password' for compatibility.
