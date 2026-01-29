<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bank_connections', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('bank_name')->nullable();
            $table->string('account_number', 100)->nullable();
            $table->string('account_type', 50)->nullable();
            $table->string('connection_status', 50)->default('active');
            $table->json('api_credentials')->nullable();
            $table->timestamp('last_sync_at')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bank_connections');
    }
};
