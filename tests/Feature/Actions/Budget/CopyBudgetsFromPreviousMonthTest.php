<?php

use App\Actions\Budget\CopyBudgetsFromPreviousMonth;
use App\Models\Budget;
use App\Models\Category;
use App\Models\Household;
use Carbon\CarbonImmutable;

/**
 * Create a budget for $category in $month.
 */
function budgetFor(Category $category, string $month, int $amount): Budget
{
    return Budget::factory()->for($category)->create([
        'household_id' => $category->household_id,
        'month' => $month,
        'amount' => $amount,
    ]);
}

it('copies last month\'s budgets into the month', function () {
    $household = Household::factory()->create();
    $rent = Category::factory()->for($household)->create();
    $supermarket = Category::factory()->for($household)->create();
    budgetFor($rent, '2026-11-01', 90000);
    budgetFor($supermarket, '2026-11-01', 40000);

    $copied = app(CopyBudgetsFromPreviousMonth::class)->handle($household, CarbonImmutable::parse('2026-12-20'));

    expect($copied)->toBe(2)
        ->and(Budget::whereDate('month', '2026-12-01')->orderBy('amount')->pluck('amount', 'category_id')->all())
        ->toBe([$supermarket->id => 40000, $rent->id => 90000]);
});

it('does not overwrite budgets that already exist in the month', function () {
    $household = Household::factory()->create();
    $supermarket = Category::factory()->for($household)->create();
    budgetFor($supermarket, '2026-11-01', 40000);
    $december = budgetFor($supermarket, '2026-12-01', 55000);

    $copied = app(CopyBudgetsFromPreviousMonth::class)->handle($household, CarbonImmutable::parse('2026-12-01'));

    expect($copied)->toBe(0)
        ->and($december->fresh()->amount)->toBe(55000)
        ->and(Budget::whereDate('month', '2026-12-01')->count())->toBe(1);
});

it('skips archived categories and categories that are no longer expenses', function () {
    $household = Household::factory()->create();
    $archived = Category::factory()->for($household)->create(['archived_at' => now()]);
    $nowIncome = Category::factory()->for($household)->create();
    budgetFor($archived, '2026-11-01', 1000);
    budgetFor($nowIncome, '2026-11-01', 1000);
    $nowIncome->update(['type' => 'income']);

    expect(app(CopyBudgetsFromPreviousMonth::class)->handle($household, CarbonImmutable::parse('2026-12-01')))->toBe(0);
});

it('copies across a year boundary and only within the household', function () {
    $household = Household::factory()->create();
    $supermarket = Category::factory()->for($household)->create();
    budgetFor($supermarket, '2026-12-01', 40000);
    $otherCategory = Category::factory()->create();
    budgetFor($otherCategory, '2026-12-01', 1000);

    $copied = app(CopyBudgetsFromPreviousMonth::class)->handle($household, CarbonImmutable::parse('2027-01-31'));

    expect($copied)->toBe(1)
        ->and($otherCategory->budgets()->count())->toBe(1)
        ->and($supermarket->budgets()->whereDate('month', '2027-01-01')->value('amount'))->toBe(40000);
});
