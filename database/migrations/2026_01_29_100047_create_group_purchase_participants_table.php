<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('group_purchase_participants', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('group_purchase_id')->constrained('group_purchases')->cascadeOnDelete();
            $table->foreignUuid('participant_tenant_id')->nullable()->constrained('tenants')->nullOnDelete();
            $table->decimal('quantity_committed', 15, 3)->nullable();
            $table->decimal('amount_paid', 15, 2)->default(0);
            $table->string('status', 50)->default('committed');
            $table->timestamp('joined_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('group_purchase_participants');
    }
};
