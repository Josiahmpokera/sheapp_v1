<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_methods', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('method_name', 100);
            $table->string('method_type', 50);
            $table->string('provider', 100)->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('requires_online')->default(false);
            $table->string('account_number', 100)->nullable();
            $table->json('api_credentials')->nullable();
            $table->decimal('commission_rate', 5, 2)->default(0);
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_methods');
    }
};
