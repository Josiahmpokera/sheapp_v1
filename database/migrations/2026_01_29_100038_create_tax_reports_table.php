<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tax_reports', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('report_period', 50)->nullable();
            $table->date('period_start')->nullable();
            $table->date('period_end')->nullable();
            $table->decimal('gross_sales', 15, 2)->nullable();
            $table->decimal('exempt_sales', 15, 2)->nullable();
            $table->decimal('taxable_sales', 15, 2)->nullable();
            $table->decimal('vat_collected', 15, 2)->nullable();
            $table->decimal('vat_payable', 15, 2)->nullable();
            $table->timestamp('generated_at')->useCurrent();
            $table->foreignId('generated_by')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tax_reports');
    }
};
