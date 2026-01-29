<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('group_purchases', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('organizer_tenant_id')->nullable()->constrained('tenants')->nullOnDelete();
            $table->foreignUuid('supplier_id')->nullable()->constrained('suppliers')->nullOnDelete();
            $table->foreignUuid('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->decimal('target_quantity', 15, 3)->nullable();
            $table->decimal('current_quantity', 15, 3)->default(0);
            $table->decimal('unit_price', 15, 2)->nullable();
            $table->decimal('bulk_discount_percent', 5, 2)->nullable();
            $table->string('status', 50)->default('open');
            $table->date('deadline')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('group_purchases');
    }
};
