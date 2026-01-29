<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Batch/lot tracking: differentiate old stock from new stock.
     * When owner has old stock and orders new stock, each receipt is a batch (received_date, optional PO).
     * Old stock = older batches; new stock = new batch from new PO. Sell using FIFO (oldest batch first) if desired.
     */
    public function up(): void
    {
        Schema::create('stock_batches', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('store_id')->constrained('stores')->cascadeOnDelete();
            $table->foreignUuid('product_id')->constrained('products')->cascadeOnDelete();
            $table->string('batch_number', 100)->nullable()->comment('Optional batch/lot number from supplier');
            $table->decimal('quantity_received', 15, 3);
            $table->decimal('quantity_remaining', 15, 3)->comment('Decreases when sold or adjusted; 0 = batch fully used');
            $table->date('received_date');
            $table->foreignUuid('purchase_order_id')->nullable()->constrained('purchase_orders')->nullOnDelete();
            $table->foreignUuid('purchase_order_item_id')->nullable()->constrained('purchase_order_items')->nullOnDelete();
            $table->date('expiry_date')->nullable()->comment('Optional; for FEFO (first-expiry-first-out)');
            $table->decimal('unit_cost', 15, 2)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['store_id', 'product_id']);
            $table->index('received_date');
            $table->index(['product_id', 'received_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_batches');
    }
};
