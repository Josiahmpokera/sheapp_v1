<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Link inventory transactions (e.g. sale, adjustment) to the batch they came from.
     * Enables FIFO reporting and "old stock vs new stock" traceability.
     */
    public function up(): void
    {
        Schema::table('inventory_transactions', function (Blueprint $table) {
            $table->foreignUuid('batch_id')->nullable()->after('product_id')
                ->constrained('stock_batches')->nullOnDelete()
                ->comment('Which batch was used (e.g. FIFO deduction)');
        });
    }

    public function down(): void
    {
        Schema::table('inventory_transactions', function (Blueprint $table) {
            $table->dropForeign(['batch_id']);
        });
    }
};
