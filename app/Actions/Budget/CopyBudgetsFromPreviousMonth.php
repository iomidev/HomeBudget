<?php

namespace App\Actions\Budget;

use App\Enums\CategoryType;
use App\Models\Budget;
use App\Models\Household;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final class CopyBudgetsFromPreviousMonth
{
    /**
     * Copy last month's budgets into $month.
     *
     * Budgets that already exist in $month are kept as they are, and
     * archived categories or categories that are no longer expense
     * categories are skipped.
     *
     * @return int the number of budgets copied
     *
     * @throws \Throwable
     */
    public function handle(Household $household, CarbonImmutable $month): int
    {
        $target = $month->startOfMonth();
        $previous = $target->subMonthNoOverflow();

        return DB::transaction(function () use ($household, $target, $previous): int {
            $alreadySet = Budget::forHousehold($household)
                ->whereDate('month', $target->toDateString())
                ->pluck('category_id');

            $toCopy = Budget::forHousehold($household)
                ->whereDate('month', $previous->toDateString())
                ->whereNotIn('category_id', $alreadySet)
                ->whereHas('category', fn ($query) => $query
                    ->whereNull('archived_at')
                    ->where('type', CategoryType::Expense->value))
                ->get();

            foreach ($toCopy as $budget) {
                $copy = new Budget([
                    'category_id' => $budget->category_id,
                    'month' => $target->toDateString(),
                    'amount' => $budget->amount,
                ]);
                $copy->household()->associate($household);
                $copy->save();
            }

            return $toCopy->count();
        });
    }
}
