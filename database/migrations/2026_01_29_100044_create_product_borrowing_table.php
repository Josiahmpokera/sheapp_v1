<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_borrowing', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('borrower_tenant_id')->nullable()->constrained('tenants')->nullOnDelete();
            $table->foreignUuid('lender_tenant_id')->nullable()->constrained('tenants')->nullOnDelete();
            $table->foreignUuid('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->decimal('quantity_borrowed', 15, 3);
            $table->decimal('unit_price', 15, 2)->nullable();
            $table->decimal('total_amount', 15, 2)->nullable();
            $table->string('status', 50)->default('pending');
            $table->timestamp('borrowed_at')->useCurrent();
            $table->timestamp('due_date')->nullable();
            $table->timestamp('returned_at')->nullable();
            $table->timestamp('settled_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_borrowing');
    }
};
