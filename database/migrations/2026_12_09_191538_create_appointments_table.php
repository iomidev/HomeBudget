<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * A member's own appointment. Every member of the household can see it,
     * only its user changes or deletes it.
     *
     * - household_id cascades: deleting a household removes its appointments.
     * - user_id (whose appointment it is) cascades: deleting a user account
     *   removes their appointments; nothing else references them.
     * - starts_at and ends_at are in the app timezone (Europe/Berlin). An
     *   all-day appointment starts at 00:00 and has no ends_at.
     * - ends_at, when set, is not before starts_at (CHECK constraint).
     *
     * The (household_id, starts_at) and (user_id, starts_at) indexes also
     * serve the household_id and user_id foreign keys.
     */
    public function up(): void
    {
        Schema::create('appointments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('household_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->dateTime('starts_at');
            $table->dateTime('ends_at')->nullable();
            $table->boolean('all_day')->default(false);
            $table->string('location')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['household_id', 'starts_at']);
            $table->index(['user_id', 'starts_at']);
        });

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement('ALTER TABLE appointments ADD CONSTRAINT appointments_ends_after_start CHECK (ends_at IS NULL OR ends_at >= starts_at)');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('appointments');
    }
};
