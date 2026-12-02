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
     * Money moved from one member of a household to another. Transfers have
     * no category and never count as income or spending.
     *
     * - household_id cascades: deleting a household removes its transfers.
     * - from_user_id (sender) and to_user_id (receiver) restrict: a user with
     *   transfers cannot be deleted until they are removed.
     * - created_by (who entered it) is set to null when that user is deleted.
     * - amount is positive cents (CHECK constraint).
     *
     * The (household_id, date), (from_user_id, date) and (to_user_id, date)
     * indexes also serve the household_id, from_user_id and to_user_id
     * foreign keys.
     */
    public function up(): void
    {
        Schema::create('transfers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('household_id')->constrained()->cascadeOnDelete();
            $table->foreignId('from_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('to_user_id')->constrained('users')->restrictOnDelete();
            $table->bigInteger('amount');
            $table->date('date');
            $table->string('description')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['household_id', 'date']);
            $table->index(['from_user_id', 'date']);
            $table->index(['to_user_id', 'date']);
        });

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement('ALTER TABLE transfers ADD CONSTRAINT transfers_amount_positive CHECK (amount > 0)');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transfers');
    }
};
