<?php

namespace App\Queries;

use App\Enums\CategoryType;
use App\Models\Budget;
use App\Models\Category;
use App\Models\Household;
use App\Models\Transaction;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Budgeted and actual spending per expense category of a household in a
 * month.
 *
 * Spent = expenses minus refunds: expense transactions are stored negative,
 * so spent is the negated sum of a category's transactions. A main
 * category's spent_total also includes its subcategories. Income categories
 * and transfers between members are never included.
 *
 * @phpstan-type CategoryLine array{id: int, name: string, archived: bool, budget: int|null, spent: int, remaining: int|null}
 * @phpstan-type MainCategoryLine array{id: int, name: string, archived: bool, budget: int|null, spent: int, spent_total: int, remaining: int|null, children: list<CategoryLine>}
 * @phpstan-type Totals array{budgeted: int, spent: int, remaining: int}
 */
final class BudgetVsActual
{
    /**
     * The lines of the month, main categories alphabetically with their
     * subcategories. Archived categories are included only when they have a
     * budget or spending in the month.
     *
     * @return list<MainCategoryLine>
     */
    public function forMonth(Household $household, CarbonImmutable $month): array
    {
        $firstOfMonth = $month->startOfMonth();

        $budgets = $this->budgets($household, $firstOfMonth);
        $spent = $this->spent($household, $firstOfMonth);

        $isShown = fn (Category $category): bool => $category->archived_at === null
            || $budgets->has($category->id)
            || $spent->has($category->id);

        $lines = [];

        $mainCategories = Category::forHousehold($household)
            ->where('type', CategoryType::Expense->value)
            ->whereNull('parent_id')
            ->with(['children' => fn ($query) => $query->orderBy('name')->orderBy('id')])
            ->orderBy('name')
            ->orderBy('id')
            ->get();

        foreach ($mainCategories as $category) {
            $children = [];

            foreach ($category->children as $child) {
                if (! $isShown($child)) {
                    continue;
                }

                $children[] = $this->line($child, $budgets->get($child->id), (int) $spent->get($child->id, 0));
            }

            $ownSpent = (int) $spent->get($category->id, 0);
            $spentTotal = $ownSpent + array_sum(array_column($children, 'spent'));

            if (! $isShown($category) && $children === []) {
                continue;
            }

            $budget = $budgets->get($category->id);

            $lines[] = [
                'id' => $category->id,
                'name' => $category->name,
                'archived' => $category->archived_at !== null,
                'budget' => $budget,
                'spent' => $ownSpent,
                'spent_total' => $spentTotal,
                'remaining' => $budget === null ? null : $budget - $spentTotal,
                'children' => $children,
            ];
        }

        return $lines;
    }

    /**
     * The month's totals for the lines of forMonth(), without counting money
     * twice.
     *
     * - budgeted: each main category's own budget; when a main category has
     *   none, its subcategories' budgets count instead. A subcategory budget
     *   under a budgeted main category is part of that budget, not extra.
     * - spent: every main category's spent_total, so each transaction counts
     *   once, also in categories without a budget.
     * - remaining: budgeted minus spent; negative when overspent.
     *
     * @param  list<MainCategoryLine>  $lines
     * @return Totals
     */
    public function totals(array $lines): array
    {
        $budgeted = 0;
        $spent = 0;

        foreach ($lines as $line) {
            $budgeted += $line['budget']
                ?? array_sum(array_map(fn (array $child): int => $child['budget'] ?? 0, $line['children']));
            $spent += $line['spent_total'];
        }

        return [
            'budgeted' => $budgeted,
            'spent' => $spent,
            'remaining' => $budgeted - $spent,
        ];
    }

    /**
     * One subcategory line.
     *
     * @return CategoryLine
     */
    private function line(Category $category, ?int $budget, int $spent): array
    {
        return [
            'id' => $category->id,
            'name' => $category->name,
            'archived' => $category->archived_at !== null,
            'budget' => $budget,
            'spent' => $spent,
            'remaining' => $budget === null ? null : $budget - $spent,
        ];
    }

    /**
     * The month's budget amount per category id.
     *
     * @return Collection<int, int>
     */
    private function budgets(Household $household, CarbonImmutable $firstOfMonth): Collection
    {
        return Budget::forHousehold($household)
            ->whereDate('month', $firstOfMonth->toDateString())
            ->pluck('amount', 'category_id')
            ->map(fn (mixed $amount): int => (int) $amount);
    }

    /**
     * The month's spending (expenses minus refunds) per expense category id.
     *
     * @return Collection<int, int>
     */
    private function spent(Household $household, CarbonImmutable $firstOfMonth): Collection
    {
        return Transaction::forHousehold($household)
            ->inMonth($firstOfMonth)
            ->whereHas('category', fn ($query) => $query->where('type', CategoryType::Expense->value))
            ->groupBy('category_id')
            ->selectRaw('category_id, -SUM(amount) as spent')
            ->pluck('spent', 'category_id')
            ->map(fn (mixed $spent): int => (int) $spent);
    }
}
