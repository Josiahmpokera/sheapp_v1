<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Support: shop can remind customer by SMS, email, or not at all.
     * - customers.reminder_preference: 'sms' | 'email' | 'whatsapp' | 'none'
     * - credit_payment_schedule.email_sent: track email reminders (sms_sent already exists)
     */
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->string('reminder_preference', 20)->default('sms')->after('on_time_payment_count')
                ->comment('sms, email, whatsapp, or none = do not send payment reminders');
        });

        Schema::table('credit_payment_schedule', function (Blueprint $table) {
            $table->boolean('email_sent')->default(false)->after('sms_sent');
            $table->timestamp('email_sent_at')->nullable()->after('email_sent');
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn('reminder_preference');
        });

        Schema::table('credit_payment_schedule', function (Blueprint $table) {
            $table->dropColumn(['email_sent', 'email_sent_at']);
        });
    }
};
