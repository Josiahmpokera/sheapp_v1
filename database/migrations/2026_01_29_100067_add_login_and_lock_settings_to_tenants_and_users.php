<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Owner customizes system lock: which methods are allowed (PIN, password, Passkey).
     * User can set up biometric or PIN and choose preferred method.
     * - tenants: allowed_login_methods (JSON), default_lock_method
     * - users: login_method_preference (user's choice among allowed)
     */
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->json('allowed_login_methods')->nullable()->after('sync_status')
                ->comment('Array: password, pin, biometric, passkey. Owner restricts which methods tenants can use.');
            $table->string('default_lock_method', 30)->nullable()->after('allowed_login_methods')
                ->comment('Default for app lock screen: pin, password, or passkey. Owner choice.');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('login_method_preference', 30)->nullable()->after('biometric_enabled')
                ->comment('User preferred method among tenant allowed: password, pin, biometric, passkey');
        });
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropColumn(['allowed_login_methods', 'default_lock_method']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('login_method_preference');
        });
    }
};
