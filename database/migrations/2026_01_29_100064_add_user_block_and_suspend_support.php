<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Owner (or manager) can block or suspend a user so they cannot use the system or see anything.
     * - status: active = normal; suspended = temporary; blocked = stopped (e.g. permanent).
     * - status_changed_by / _at: who blocked/suspended and when (audit).
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('status', 20)->default('active')->after('is_active')
                ->comment('active = can use system; suspended = temporary; blocked = cannot use or see anything');
            $table->timestamp('status_changed_at')->nullable()->after('status');
            $table->foreignId('status_changed_by')->nullable()->after('status_changed_at')
                ->constrained('users')->nullOnDelete()
                ->comment('User who suspended/blocked this user (e.g. owner)');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['status_changed_by']);
            $table->dropColumn(['status', 'status_changed_at', 'status_changed_by']);
        });
    }
};
