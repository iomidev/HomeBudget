<?php

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\Transfer;
use App\Models\User;
use App\Queries\MonthlyIncomeAndSpending;
use Carbon\CarbonImmutable;

beforeEach(function () {
    $this->owner = User::factory()->create(['name' => 'Anna']);
    $this->household = $this->owner->currentHousehold();
    $this->partner = User::factory()->hasAttached($this->household)->create(['name' => 'Ben', 'role' => UserRole::Member]);
    $this->salary = Category::factory()->for($this->household)->income()->create();
    $this->supermarket = Category::factory()->for($this->household)->create();
    $this->december = CarbonImmutable::parse('2026-12-01');
});

/**
 * Record a December transaction of $amount cents for $user in $category.
 */
function record(User $user, Category $category, int $amount, string $date = '2026-12-10'): Transaction
{
    return Transaction::factory()->for($user)->for($category)->create(['amount' => $amount, 'date' => $date]);
}

it('sums income and spending, in total and per member', function () {
    record($this->owner, $this->salary, 300000);
    record($this->partner, $this->salary, 250000);
    record($this->owner, $this->supermarket, -4000);
    record($this->partner, $this->supermarket, -6000);

    expect(app(MonthlyIncomeAndSpending::class)->forMonth($this->household, $this->december))->toBe([
        'income' => 550000,
        'spending' => 10000,
        'net' => 540000,
        'members' => [
            ['id' => $this->owner->id, 'name' => 'Anna', 'income' => 300000, 'spending' => 4000],
            ['id' => $this->partner->id, 'name' => 'Ben', 'income' => 250000, 'spending' => 6000],
        ],
    ]);
});

it('lets refunds reduce spending and income', function () {
    record($this->owner, $this->supermarket, -5000);
    record($this->owner, $this->supermarket, 1500);
    record($this->owner, $this->salary, 300000);
    record($this->owner, $this->salary, -20000);

    $summary = app(MonthlyIncomeAndSpending::class)->forMonth($this->household, $this->december);

    expect($summary['spending'])->toBe(3500)
        ->and($summary['income'])->toBe(280000)
        ->and($summary['net'])->toBe(276500);
});

it('never includes transfers between members', function () {
    Transfer::factory()->between($this->partner, $this->owner)->create(['date' => '2026-12-05', 'amount' => 50000]);

    $summary = app(MonthlyIncomeAndSpending::class)->forMonth($this->household, $this->december);

    expect($summary['income'])->toBe(0)
        ->and($summary['spending'])->toBe(0)
        ->and(array_column($summary['members'], 'income'))->toBe([0, 0])
        ->and(array_column($summary['members'], 'spending'))->toBe([0, 0]);
});

it('only counts the month and the household, and lists members without transactions', function () {
    record($this->owner, $this->supermarket, -1000, '2026-11-30');
    record($this->owner, $this->supermarket, -1000, '2027-01-01');
    Transaction::factory()->create(['date' => '2026-12-10', 'amount' => -9999]);

    $summary = app(MonthlyIncomeAndSpending::class)->forMonth($this->household, $this->december);

    expect($summary)->toMatchArray(['income' => 0, 'spending' => 0, 'net' => 0])
        ->and(array_column($summary['members'], 'name'))->toBe(['Anna', 'Ben']);
});
