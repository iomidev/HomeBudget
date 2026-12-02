<?php

namespace App\Actions\Budget;

use App\Enums\CategoryType;
use App\Models\Budget;
use App\Models\Category;
use App\Models\Household;
use Carbon\CarbonImmutable;
use InvalidArgumentException;

final class SetBudget
{
    /**
     * Set the budget of an expense category for a month: create it, change
     * its amount, or remove it when the amount is null.
     *
     * @param  int|null  $amount  positive cents, or null to remove the budget
     * @return Budget|null the budget, or null when it was removed
     *
     * @throws InvalidArgumentException when the category is not an expense category of the household, or the amount is not positive
     */
    public function handle(Household $household, Category $category, CarbonImmutable $month, ?int $amount): ?Budget
    {
        if ($category->household_id !== $household->id) {
            throw new InvalidArgumentException('The category does not belong to the household.');
        }

        if ($category->type !== CategoryType::Expense) {
            throw new InvalidArgumentException('Budgets can only be set for expense categories.');
        }

        $firstOfMonth = $month->startOfMonth()->toDateString();

        if ($amount === null) {
            $category->budgets()->whereDate('month', $firstOfMonth)->delete();

            return null;
        }

        if ($amount <= 0) {
            throw new InvalidArgumentException('The budget must be greater than 0.');
        }

        $budget = $category->budgets()->whereDate('month', $firstOfMonth)->first()
            ?? new Budget(['category_id' => $category->id, 'month' => $firstOfMonth]);

        $budget->household()->associate($household);
        $budget->amount = $amount;
        $budget->save();

        return $budget;
    }
}
