<?php

use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\Budget;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

it('redirects guests to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

it('lets authenticated users visit the dashboard', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertOk();
});

it('shares the authenticated user\'s household with the page', function () {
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

it('shows this month\'s income, spending per member and budget status with over-budget categories', function () {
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

it('shows an empty dashboard instead of an error to a user without a household', function () {
    $user = User::factory()->create(['role' => UserRole::Admin]);
    $user->households()->detach();

    $this->actingAs($user->fresh())
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('summary', null)
            ->where('budget', null)
            ->where('appointments', []));
});

it('lists an over-budget main category, and nothing when every category is within budget', function (int $spent, array $expectedOverBudget) {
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

it('never shows another household\'s income, spending, members or budgets', function () {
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

it('shows the household\'s appointments of today and the next 7 days, in start order, with their member', function () {
    $this->travelTo(now()->setDate(2026, 12, 15)->setTime(15, 0));
    $owner = User::factory()->create(['name' => 'Anna']);
    $partner = User::factory()->hasAttached($owner->currentHousehold())->create(['name' => 'Ben', 'role' => UserRole::Member]);
    $lastDay = Appointment::factory()->ownedBy($owner)->create(['title' => 'Car service', 'starts_at' => '2026-12-22 23:30', 'ends_at' => null]);
    $earlierToday = Appointment::factory()->ownedBy($partner)->create(['title' => 'Dentist', 'starts_at' => '2026-12-15 09:00']);
    $allDay = Appointment::factory()->ownedBy($partner)->allDay()->create(['title' => 'School trip', 'starts_at' => '2026-12-17']);
    Appointment::factory()->ownedBy($owner)->create(['starts_at' => '2026-12-14 23:59', 'ends_at' => null]);
    Appointment::factory()->ownedBy($owner)->create(['starts_at' => '2026-12-23 00:00', 'ends_at' => null]);

    $this->actingAs($owner)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('appointments', [
            ['id' => $earlierToday->id, 'title' => 'Dentist', 'date' => '2026-12-15', 'all_day' => false, 'start_time' => '09:00', 'member' => 'Ben'],
            ['id' => $allDay->id, 'title' => 'School trip', 'date' => '2026-12-17', 'all_day' => true, 'start_time' => null, 'member' => 'Ben'],
            ['id' => $lastDay->id, 'title' => 'Car service', 'date' => '2026-12-22', 'all_day' => false, 'start_time' => '23:30', 'member' => 'Anna'],
        ]));
});

it('shows at most the next 10 appointments', function () {
    $this->travelTo(now()->setDate(2026, 12, 15)->setTime(8, 0));
    $user = User::factory()->create();
    $appointments = collect(range(1, 11))->map(fn (int $hour) => Appointment::factory()->ownedBy($user)->create([
        'starts_at' => sprintf('2026-12-16 %02d:00', $hour + 6),
        'ends_at' => null,
    ]));

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('appointments', 10)
            ->where('appointments.0.id', $appointments->first()->id)
            ->where('appointments.9.id', $appointments[9]->id));
});

it('never shows another household\'s appointments', function () {
    $this->travelTo(now()->setDate(2026, 12, 15));
    $user = User::factory()->create();
    Appointment::factory()->create(['starts_at' => '2026-12-16 09:00']);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('appointments', []));
});
