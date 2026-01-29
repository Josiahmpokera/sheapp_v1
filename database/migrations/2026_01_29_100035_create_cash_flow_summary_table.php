<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cash_flow_summary', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->date('summary_date');
            $table->decimal('opening_balance', 15, 2)->nullable();
            $table->decimal('total_income', 15, 2)->nullable();
            $table->decimal('total_expenses', 15, 2)->nullable();
            $table->decimal('closing_balance', 15, 2)->nullable();
            $table->decimal('cash_on_hand', 15, 2)->nullable();
            $table->decimal('mobile_money_balance', 15, 2)->nullable();
            $table->decimal('bank_balance', 15, 2)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['tenant_id', 'summary_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_flow_summary');
    }
};
