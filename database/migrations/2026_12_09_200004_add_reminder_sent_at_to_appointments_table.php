<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * reminder_sent_at is set when the appointment's user was emailed the
     * 24-hour reminder (SendAppointmentReminders), so it is sent only once.
     * UpdateAppointment clears it when the start moves. The index serves the
     * scheduled lookup of appointments still waiting for their reminder.
     */
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->timestamp('reminder_sent_at')->nullable()->after('notes');

            $table->index(['reminder_sent_at', 'starts_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropIndex(['reminder_sent_at', 'starts_at']);
            $table->dropColumn('reminder_sent_at');
        });
    }
};
