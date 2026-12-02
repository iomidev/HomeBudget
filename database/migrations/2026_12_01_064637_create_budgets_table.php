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
     * One budget per category and month, for expense categories only (the
     * expense rule spans two tables, so validation and the SetBudget action
     * enforce it).
     *
     * - household_id and category_id cascade: budgets go with their household
     *   or category.
     * - month is always the 1st of a month (CHECK constraint).
     * - amount is positive cents (CHECK constraint).
     *
     * The unique (category_id, month) index also serves the category_id
     * foreign key, and (household_id, month) the household_id foreign key.
     */
    public function up(): void
    {
        Schema::create('budgets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('household_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->date('month');
            $table->bigInteger('amount');
            $table->timestamps();

            $table->unique(['category_id', 'month']);
            $table->index(['household_id', 'month']);
        });

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement('ALTER TABLE budgets ADD CONSTRAINT budgets_amount_positive CHECK (amount > 0)');
            DB::statement('ALTER TABLE budgets ADD CONSTRAINT budgets_month_first_day CHECK (DAYOFMONTH(month) = 1)');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('budgets');
    }
};
