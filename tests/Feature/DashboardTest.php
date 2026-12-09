<?php

use App\Enums\UserRole;
use App\Models\Budget;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertOk();
});

test('the authenticated user\'s household is shared with the page', function () {
    $user = User::factory()->create();
    $household = $user->households()->sole();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('auth.household', [
                'id' => $household->id,
                'user_id' => $user->id,
                'name' => $household->name,
                'currency' => 'EUR',
            ]));
});

test('shows this month\'s income, spending per member and budget status with over-budget categories', function () {
    $this->travelTo(now()->setDate(2026, 12, 15));
    $owner = User::factory()->create(['name' => 'Anna']);
    $household = $owner->currentHousehold();
    $partner = User::factory()->hasAttached($household)->create(['name' => 'Ben', 'role' => UserRole::Member]);
    $salary = Category::factory()->for($household)->income()->create();
    $food = Category::factory()->for($household)->create(['name' => 'Food']);
    $groceries = Category::factory()->childOf($food)->create(['name' => 'Groceries']);
    Budget::factory()->for($food)->create(['household_id' => $household->id, 'month' => '2026-12-01', 'amount' => 60000]);
    Budget::factory()->for($groceries)->create(['household_id' => $household->id, 'month' => '2026-12-01', 'amount' => 20000]);
    Transaction::factory()->for($owner)->for($salary)->create(['date' => '2026-12-01', 'amount' => 300000]);
    Transaction::factory()->for($partner)->for($groceries)->create(['date' => '2026-12-05', 'amount' => -25000]);
    Transaction::factory()->for($owner)->for($salary)->create(['date' => '2026-11-30', 'amount' => 999999]);

    $this->actingAs($partner)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('month', '2026-12')
            ->where('currency', 'EUR')
            ->where('summary', [
                'income' => 300000,
                'spending' => 25000,
                'net' => 275000,
                'members' => [
                    ['id' => $owner->id, 'name' => 'Anna', 'income' => 300000, 'spending' => 0],
                    ['id' => $partner->id, 'name' => 'Ben', 'income' => 0, 'spending' => 25000],
                ],
            ])
            ->where('budget.totals', ['budgeted' => 60000, 'spent' => 25000, 'remaining' => 35000])
            ->where('budget.over_budget', [
                ['id' => $groceries->id, 'name' => 'Food › Groceries', 'over' => 5000],
            ]));
});

test('a user without a household sees an empty dashboard instead of an error', function () {
    $user = User::factory()->create(['role' => UserRole::Admin]);
    $user->households()->detach();

    $this->actingAs($user->fresh())
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('summary', null)
            ->where('budget', null));
});

test('lists an over-budget main category, and nothing when every category is within budget', function (int $spent, array $expectedOverBudget) {
    $this->travelTo(now()->setDate(2026, 12, 15));
    $user = User::factory()->create();
    $rent = Category::factory()->for($user->currentHousehold())->create(['name' => 'Rent']);
    Budget::factory()->for($rent)->create(['household_id' => $rent->household_id, 'month' => '2026-12-01', 'amount' => 90000]);
    Transaction::factory()->for($user)->for($rent)->create(['date' => '2026-12-01', 'amount' => -$spent]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('budget.over_budget', array_map(
            fn (array $line) => ['id' => $rent->id, ...$line],
            $expectedOverBudget,
        )));
})->with([
    'over budget' => [95000, [['name' => 'Rent', 'over' => 5000]]],
    'exactly on budget' => [90000, []],
]);

test('never shows another household\'s income, spending, members or budgets', function () {
    $this->travelTo(now()->setDate(2026, 12, 15));
    $user = User::factory()->create(['name' => 'Anna']);
    $stranger = User::factory()->create();
    $strangersCategory = Category::factory()->for($stranger->currentHousehold())->create();
    Budget::factory()->for($strangersCategory)->create(['household_id' => $strangersCategory->household_id, 'month' => '2026-12-01', 'amount' => 1000]);
    Transaction::factory()->for($stranger)->for($strangersCategory)->create(['date' => '2026-12-05', 'amount' => -5000]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('summary', [
                'income' => 0,
                'spending' => 0,
                'net' => 0,
                'members' => [['id' => $user->id, 'name' => 'Anna', 'income' => 0, 'spending' => 0]],
            ])
            ->where('budget', [
                'totals' => ['budgeted' => 0, 'spent' => 0, 'remaining' => 0],
                'over_budget' => [],
            ]));
});
