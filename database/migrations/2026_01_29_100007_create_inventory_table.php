<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('store_id')->constrained('stores')->cascadeOnDelete();
            $table->foreignUuid('product_id')->constrained('products')->cascadeOnDelete();
            $table->decimal('quantity_on_hand', 15, 3)->default(0);
            $table->decimal('reorder_level', 15, 3)->default(10);
            $table->decimal('reorder_quantity', 15, 3)->default(50);
            $table->decimal('maximum_stock_level', 15, 3)->nullable();
            $table->timestamp('last_counted_at')->nullable();
            $table->timestamp('last_restocked_at')->nullable();
            $table->string('location_in_store', 100)->nullable();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->unique(['store_id', 'product_id']);
        });

        Schema::table('inventory', function (Blueprint $table) {
            $table->index('store_id');
            $table->index('product_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory');
    }
};
