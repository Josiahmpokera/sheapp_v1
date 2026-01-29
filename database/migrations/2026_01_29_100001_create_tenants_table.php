<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenants', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('business_name');
            $table->string('business_type', 100)->nullable();
            $table->string('subscription_tier', 50)->default('FREE');
            $table->string('tin_number', 50)->nullable();
            $table->string('vrn_number', 50)->nullable();
            $table->string('license_number', 100)->nullable();
            $table->string('phone_number', 20)->unique();
            $table->string('email')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('subscription_expires_at')->nullable();
            $table->boolean('offline_mode_enabled')->default(true);
            $table->string('sync_status', 50)->default('synced');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenants');
    }
};
