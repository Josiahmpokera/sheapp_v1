<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('sale_id')->constrained('sales')->cascadeOnDelete();
            $table->foreignUuid('payment_method_id')->nullable()->constrained('payment_methods')->nullOnDelete();
            $table->string('payment_type', 50);
            $table->decimal('amount', 15, 2);
            $table->string('reference_number', 100)->nullable();
            $table->string('status', 50)->default('pending');
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('confirmed_at')->nullable();
            $table->string('customer_phone', 20)->nullable();
            $table->string('provider', 50)->nullable();
            $table->string('provider_reference', 100)->nullable();
            $table->boolean('processed_offline')->default(false);
            $table->boolean('synced')->default(false);
            $table->integer('retry_count')->default(0);
            $table->text('error_message')->nullable();
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->index('sale_id');
            $table->index('synced');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
