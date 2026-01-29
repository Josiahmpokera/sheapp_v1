<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sales', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('sale_number', 50)->unique();
            $table->foreignUuid('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignUuid('store_id')->nullable()->constrained('stores')->nullOnDelete();
            $table->foreignUuid('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->foreignId('cashier_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('sale_type', 50)->default('retail');
            $table->string('status', 50)->default('completed');
            $table->decimal('subtotal', 15, 2);
            $table->decimal('tax_amount', 15, 2)->default(0);
            $table->decimal('discount_amount', 15, 2)->default(0);
            $table->decimal('total_amount', 15, 2);
            $table->decimal('amount_paid', 15, 2)->default(0);
            $table->decimal('amount_due', 15, 2)->default(0);
            $table->string('payment_status', 50)->default('paid');
            $table->text('notes')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->boolean('synced')->default(false);
            $table->boolean('created_offline')->default(false);
            $table->string('fiscal_receipt_number', 100)->nullable();
            $table->string('fiscal_verification_code', 100)->nullable();
            $table->boolean('tra_submitted')->default(false);
            $table->timestamp('tra_submitted_at')->nullable();
            $table->boolean('created_via_voice')->default(false);
            $table->text('voice_command_text')->nullable();
        });

        Schema::table('sales', function (Blueprint $table) {
            $table->index('tenant_id');
            $table->index('store_id');
            $table->index('customer_id');
            $table->index('created_at');
            $table->index('synced');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sales');
    }
};
