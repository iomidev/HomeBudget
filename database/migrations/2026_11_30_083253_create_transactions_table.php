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
     * - household_id cascades: deleting a household removes its transactions.
     * - user_id (whose money it is) and category_id restrict: a user or
     *   category with transactions cannot be deleted by accident. Deleting a
     *   user account removes their transactions first (DeleteUserAccount);
     *   a used category is archived instead.
     * - created_by (who entered it) is set to null when that user is deleted.
     * - amount is signed cents and never 0 (CHECK constraint).
     *
     * The (household_id, date), (user_id, date) and (category_id, date)
     * indexes also serve the household_id, user_id and category_id foreign keys.
     */
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('household_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->date('date');
            $table->bigInteger('amount');
            $table->string('description')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['household_id', 'date']);
            $table->index(['user_id', 'date']);
            $table->index(['category_id', 'date']);
        });

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement('ALTER TABLE transactions ADD CONSTRAINT transactions_amount_not_zero CHECK (amount <> 0)');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
