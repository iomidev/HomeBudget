<?php

use App\Enums\UserRole;
use App\Models\Budget;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\Transfer;
use App\Models\User;
use App\Queries\BudgetVsActual;
use Carbon\CarbonImmutable;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->household = $this->user->currentHousehold();
    $this->december = CarbonImmutable::parse('2026-12-01');
});

/**
 * Record a transaction of $amount cents (negative = spending) in $category.
 */
function spend(User $user, Category $category, int $amount, string $date = '2026-12-10'): Transaction
{
    return Transaction::factory()->for($user)->for($category)->create(['amount' => $amount, 'date' => $date]);
}

/**
 * Set the December budget of $category.
 */
function budgetDecember(Category $category, int $amount): Budget
{
    return Budget::factory()->for($category)->create([
        'household_id' => $category->household_id,
        'month' => '2026-12-01',
        'amount' => $amount,
    ]);
}

it('counts subcategory spending toward the main category', function () {
    $food = Category::factory()->for($this->household)->create(['name' => 'Food']);
    $groceries = Category::factory()->childOf($food)->create(['name' => 'Groceries']);
    $restaurants = Category::factory()->childOf($food)->create(['name' => 'Restaurants']);
    budgetDecember($food, 60000);
    budgetDecember($groceries, 40000);
    spend($this->user, $food, -1000);
    spend($this->user, $groceries, -25000);
    spend($this->user, $restaurants, -8000);

    $lines = app(BudgetVsActual::class)->forMonth($this->household, $this->december);

    expect($lines)->toBe([[
        'id' => $food->id,
        'name' => 'Food',
        'archived' => false,
        'budget' => 60000,
        'spent' => 1000,
        'spent_total' => 34000,
        'remaining' => 26000,
        'children' => [
            ['id' => $groceries->id, 'name' => 'Groceries', 'archived' => false, 'budget' => 40000, 'spent' => 25000, 'remaining' => 15000],
            ['id' => $restaurants->id, 'name' => 'Restaurants', 'archived' => false, 'budget' => null, 'spent' => 8000, 'remaining' => null],
        ],
    ]]);
});

it('lets refunds reduce spending and shows overspending as negative remaining', function () {
    $supermarket = Category::factory()->for($this->household)->create();
    budgetDecember($supermarket, 10000);
    spend($this->user, $supermarket, -15000);
    spend($this->user, $supermarket, 2000);

    $line = app(BudgetVsActual::class)->forMonth($this->household, $this->december)[0];

    expect($line['spent_total'])->toBe(13000)
        ->and($line['remaining'])->toBe(-3000);
});

it('counts spending of every member, but only of the month and the household', function () {
    $partner = User::factory()->hasAttached($this->household)->create(['role' => UserRole::Member]);
    $supermarket = Category::factory()->for($this->household)->create();
    spend($this->user, $supermarket, -1000);
    spend($partner, $supermarket, -2000);
    spend($this->user, $supermarket, -5000, '2026-11-30');
    spend($this->user, $supermarket, -5000, '2027-01-01');
    Transaction::factory()->create(['date' => '2026-12-10', 'amount' => -9999]);

    $line = app(BudgetVsActual::class)->forMonth($this->household, $this->december)[0];

    expect($line['spent_total'])->toBe(3000);
});

it('leaves out income categories and transfers between members', function () {
    $partner = User::factory()->hasAttached($this->household)->create(['role' => UserRole::Member]);
    $supermarket = Category::factory()->for($this->household)->create();
    $salary = Category::factory()->for($this->household)->income()->create();
    spend($this->user, $supermarket, -1000);
    spend($this->user, $salary, 300000);
    Transfer::factory()->between($partner, $this->user)->create(['date' => '2026-12-10', 'amount' => 50000]);

    $lines = app(BudgetVsActual::class)->forMonth($this->household, $this->december);

    expect($lines)->toHaveCount(1)
        ->and($lines[0]['id'])->toBe($supermarket->id)
        ->and($lines[0]['spent_total'])->toBe(1000);
});

it('shows active categories without data, and archived ones only when they have a budget or spending', function () {
    $active = Category::factory()->for($this->household)->create(['name' => 'Active']);
    Category::factory()->for($this->household)->create(['name' => 'Archived, unused', 'archived_at' => now()]);
    $archivedUsed = Category::factory()->for($this->household)->create(['name' => 'Archived, used', 'archived_at' => now()]);
    spend($this->user, $archivedUsed, -500);

    $lines = app(BudgetVsActual::class)->forMonth($this->household, $this->december);

    expect(array_column($lines, 'name'))->toBe(['Active', 'Archived, used'])
        ->and($lines[0])->toMatchArray(['budget' => null, 'spent' => 0, 'spent_total' => 0, 'remaining' => null])
        ->and($lines[1]['archived'])->toBeTrue();
});

it('hides an unused archived subcategory under an active main category', function () {
    $food = Category::factory()->for($this->household)->create(['name' => 'Food']);
    Category::factory()->childOf($food)->create(['name' => 'Old', 'archived_at' => now()]);
    $groceries = Category::factory()->childOf($food)->create(['name' => 'Groceries']);

    $lines = app(BudgetVsActual::class)->forMonth($this->household, $this->december);

    expect(array_column($lines[0]['children'], 'id'))->toBe([$groceries->id]);
});

it('keeps an unused archived main category when one of its subcategories has spending', function () {
    $food = Category::factory()->for($this->household)->create(['name' => 'Food', 'archived_at' => now()]);
    $groceries = Category::factory()->childOf($food)->create(['name' => 'Groceries', 'archived_at' => now()]);
    spend($this->user, $groceries, -700);

    $lines = app(BudgetVsActual::class)->forMonth($this->household, $this->december);

    expect($lines)->toHaveCount(1)
        ->and($lines[0])->toMatchArray(['id' => $food->id, 'archived' => true, 'spent' => 0, 'spent_total' => 700]);
});

it('counts the whole month when given a date in the middle of it', function () {
    $supermarket = Category::factory()->for($this->household)->create();
    budgetDecember($supermarket, 10000);
    spend($this->user, $supermarket, -1000, '2026-12-01');
    spend($this->user, $supermarket, -2000, '2026-12-31');

    $line = app(BudgetVsActual::class)->forMonth($this->household, CarbonImmutable::parse('2026-12-20'))[0];

    expect($line)->toMatchArray(['budget' => 10000, 'spent_total' => 3000]);
});

describe('totals', function () {
    it('counts a main category\'s budget, not its subcategories\' budgets as well', function () {
        $food = Category::factory()->for($this->household)->create();
        $groceries = Category::factory()->childOf($food)->create();
        budgetDecember($food, 60000);
        budgetDecember($groceries, 40000);
        spend($this->user, $groceries, -25000);

        $query = app(BudgetVsActual::class);

        expect($query->totals($query->forMonth($this->household, $this->december)))
            ->toBe(['budgeted' => 60000, 'spent' => 25000, 'remaining' => 35000]);
    });

    it('counts subcategory budgets when the main category has no budget', function () {
        $food = Category::factory()->for($this->household)->create();
        $groceries = Category::factory()->childOf($food)->create();
        $restaurants = Category::factory()->childOf($food)->create();
        budgetDecember($groceries, 40000);
        budgetDecember($restaurants, 10000);

        $query = app(BudgetVsActual::class);

        expect($query->totals($query->forMonth($this->household, $this->december))['budgeted'])->toBe(50000);
    });

    it('counts every expense once, also in categories without a budget, and goes negative when overspent', function () {
        $rent = Category::factory()->for($this->household)->create();
        $food = Category::factory()->for($this->household)->create();
        $groceries = Category::factory()->childOf($food)->create();
        budgetDecember($rent, 90000);
        spend($this->user, $rent, -90000);
        spend($this->user, $food, -3000);
        spend($this->user, $groceries, -7000);
        spend($this->user, $groceries, 1000);

        $query = app(BudgetVsActual::class);

        expect($query->totals($query->forMonth($this->household, $this->december)))
            ->toBe(['budgeted' => 90000, 'spent' => 99000, 'remaining' => -9000]);
    });

    it('is zero for a month without budgets or spending', function () {
        Category::factory()->for($this->household)->create();

        $query = app(BudgetVsActual::class);

        expect($query->totals($query->forMonth($this->household, $this->december)))
            ->toBe(['budgeted' => 0, 'spent' => 0, 'remaining' => 0]);
    });
});
