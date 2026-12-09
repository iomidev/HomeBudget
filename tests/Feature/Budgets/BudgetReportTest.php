<?php

use App\Enums\UserRole;
use App\Models\Budget;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\Transfer;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo(now()->setDate(2026, 12, 15));
    $this->user = User::factory()->create();
    $this->household = $this->user->currentHousehold();
});

test('guests are redirected to the login page', function () {
    auth()->logout();

    $this->get(route('budgets.report'))->assertRedirect(route('login'));
});

test('shows this month\'s lines and totals with links to the neighbouring months', function () {
    $partner = User::factory()->hasAttached($this->household)->create(['role' => UserRole::Member]);
    $food = Category::factory()->for($this->household)->create(['name' => 'Food']);
    $groceries = Category::factory()->childOf($food)->create(['name' => 'Groceries']);
    Budget::factory()->for($food)->create(['household_id' => $this->household->id, 'month' => '2026-12-01', 'amount' => 60000]);
    Budget::factory()->for($groceries)->create(['household_id' => $this->household->id, 'month' => '2026-12-01', 'amount' => 40000]);
    Transaction::factory()->for($this->user)->for($groceries)->create(['date' => '2026-12-03', 'amount' => -25000]);
    Transaction::factory()->for($partner)->for($groceries)->create(['date' => '2026-12-04', 'amount' => -5000]);
    Transfer::factory()->between($partner, $this->user)->create(['date' => '2026-12-05', 'amount' => 50000]);

    $this->actingAs($this->user)
        ->get(route('budgets.report'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('budgets/Report')
            ->where('month', '2026-12')
            ->where('previousMonth', '2026-11')
            ->where('nextMonth', '2027-01')
            ->where('currency', 'EUR')
            ->where('lines.0.name', 'Food')
            ->where('lines.0.spent_total', 30000)
            ->where('lines.0.remaining', 30000)
            ->where('lines.0.children.0.name', 'Groceries')
            ->where('lines.0.children.0.spent', 30000)
            ->where('totals', ['budgeted' => 60000, 'spent' => 30000, 'remaining' => 30000]));
});

test('shows another month', function () {
    $rent = Category::factory()->for($this->household)->create();
    Transaction::factory()->for($this->user)->for($rent)->create(['date' => '2026-11-01', 'amount' => -90000]);

    $this->actingAs($this->user)
        ->get(route('budgets.report', ['month' => '2026-11']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('month', '2026-11')
            ->where('totals.spent', 90000));
});

test('never includes another household\'s budgets or spending', function () {
    $foreignCategory = Category::factory()->create();
    Budget::factory()->for($foreignCategory)->create(['household_id' => $foreignCategory->household_id, 'month' => '2026-12-01']);
    Transaction::factory()->create(['date' => '2026-12-05', 'amount' => -1000]);

    $this->actingAs($this->user)
        ->get(route('budgets.report'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('lines', 0)
            ->where('totals', ['budgeted' => 0, 'spent' => 0, 'remaining' => 0]));
});

test('rejects an invalid month', function () {
    $this->actingAs($this->user)
        ->get(route('budgets.report', ['month' => '2026-13']))
        ->assertSessionHasErrors(['month' => 'The month field must match the format Y-m.']);
});

test('a user without a household gets 403', function () {
    $this->user->households()->detach();

    $this->actingAs($this->user->fresh())->get(route('budgets.report'))->assertForbidden();
});
