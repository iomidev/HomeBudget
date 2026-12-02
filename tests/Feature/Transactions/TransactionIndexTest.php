<?php

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo(now()->setDate(2026, 11, 15));
});

test('guests are redirected to the login page', function () {
    $this->get(route('transactions.index'))->assertRedirect(route('login'));
});

test('lists the current month by default, newest first, with category, member and signed amount', function () {
    $user = User::factory()->create(['name' => 'Anna']);
    $food = Category::factory()->for($user->currentHousehold())->create(['name' => 'Food']);
    $groceries = Category::factory()->childOf($food)->create(['name' => 'Groceries']);
    $older = Transaction::factory()->for($user)->for($groceries)->create(['date' => '2026-11-02', 'amount' => -4250, 'description' => 'Shop']);
    $newer = Transaction::factory()->for($user)->for($groceries)->create(['date' => '2026-11-20', 'amount' => -1000]);
    Transaction::factory()->for($user)->for($groceries)->create(['date' => '2026-10-31']);

    $this->actingAs($user)
        ->get(route('transactions.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('transactions/Index')
            ->where('filters', ['month' => '2026-11', 'member' => null, 'category' => null])
            ->where('currency', 'EUR')
            ->has('transactions.data', 2)
            ->where('transactions.data.0.id', $newer->id)
            ->where('transactions.data.1', [
                'id' => $older->id,
                'date' => '2026-11-02',
                'amount' => -4250,
                'description' => 'Shop',
                'member' => 'Anna',
                'category' => 'Groceries',
                'parent_category' => 'Food',
                'category_type' => 'expense',
                'flagged' => false,
                'can_delete' => true,
            ]));
});

test('orders transactions of the same day by newest entry first', function () {
    $user = User::factory()->create();
    $category = Category::factory()->for($user->currentHousehold())->create();
    $first = Transaction::factory()->for($user)->for($category)->create(['date' => '2026-11-10']);
    $second = Transaction::factory()->for($user)->for($category)->create(['date' => '2026-11-10']);

    $this->actingAs($user)
        ->get(route('transactions.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('transactions.data.0.id', $second->id)
            ->where('transactions.data.1.id', $first->id));
});

test('filters by month', function () {
    $user = User::factory()->create();
    $category = Category::factory()->for($user->currentHousehold())->create();
    $october = Transaction::factory()->for($user)->for($category)->create(['date' => '2026-10-31']);
    Transaction::factory()->for($user)->for($category)->create(['date' => '2026-11-01']);

    $this->actingAs($user)
        ->get(route('transactions.index', ['month' => '2026-10']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.month', '2026-10')
            ->has('transactions.data', 1)
            ->where('transactions.data.0.id', $october->id));
});

test('filters by member', function () {
    $owner = User::factory()->create();
    $partner = User::factory()->hasAttached($owner->currentHousehold())->create(['role' => UserRole::Member]);
    $category = Category::factory()->for($owner->currentHousehold())->create();
    Transaction::factory()->for($owner)->for($category)->create(['date' => '2026-11-05']);
    $partners = Transaction::factory()->for($partner)->for($category)->create(['date' => '2026-11-05']);

    $this->actingAs($owner)
        ->get(route('transactions.index', ['member' => $partner->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('transactions.data', 1)
            ->where('transactions.data.0.id', $partners->id));
});

test('filtering by a main category includes its subcategories', function () {
    $user = User::factory()->create();
    $household = $user->currentHousehold();
    $food = Category::factory()->for($household)->create();
    $groceries = Category::factory()->childOf($food)->create();
    $rent = Category::factory()->for($household)->create();
    $onFood = Transaction::factory()->for($user)->for($food)->create(['date' => '2026-11-05']);
    $onGroceries = Transaction::factory()->for($user)->for($groceries)->create(['date' => '2026-11-04']);
    Transaction::factory()->for($user)->for($rent)->create(['date' => '2026-11-03']);

    $this->actingAs($user)
        ->get(route('transactions.index', ['category' => $food->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('transactions.data', 2)
            ->where('transactions.data.0.id', $onFood->id)
            ->where('transactions.data.1.id', $onGroceries->id));

    $this->actingAs($user)
        ->get(route('transactions.index', ['category' => $groceries->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('transactions.data', 1)
            ->where('transactions.data.0.id', $onGroceries->id));
});

test('paginates 25 per page and keeps the filters in the page links', function () {
    $user = User::factory()->create();
    $category = Category::factory()->for($user->currentHousehold())->create();
    Transaction::factory()->count(26)->for($user)->for($category)->create(['date' => '2026-11-05']);

    $this->actingAs($user)
        ->get(route('transactions.index', ['month' => '2026-11', 'page' => 2]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('transactions.data', 1)
            ->where('transactions.total', 26)
            ->where('transactions.links.1.url', fn (string $url) => str_contains($url, 'month=2026-11')));
});

test('offers the household members and categories, including archived ones, as filter options', function () {
    $owner = User::factory()->create(['name' => 'Anna']);
    $household = $owner->currentHousehold();
    $partner = User::factory()->hasAttached($household)->create(['name' => 'Ben', 'role' => UserRole::Member]);
    $food = Category::factory()->for($household)->create(['name' => 'Food', 'archived_at' => now()]);
    $groceries = Category::factory()->childOf($food)->create(['name' => 'Groceries']);
    User::factory()->create();
    Category::factory()->create();

    $this->actingAs($owner)
        ->get(route('transactions.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('members', [['id' => $owner->id, 'name' => 'Anna'], ['id' => $partner->id, 'name' => 'Ben']])
            ->where('categories', [[
                'id' => $food->id,
                'name' => 'Food',
                'type' => 'expense',
                'children' => [['id' => $groceries->id, 'name' => 'Groceries']],
            ]]));
});

test('never lists transactions of another household', function () {
    $user = User::factory()->create();
    Transaction::factory()->create(['date' => '2026-11-05']);

    $this->actingAs($user)
        ->get(route('transactions.index'))
        ->assertInertia(fn (Assert $page) => $page->has('transactions.data', 0));
});

test('rejects a member or category of another household and an invalid month', function (string $filter, Closure $value) {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('transactions.index', [$filter => $value()]))
        ->assertSessionHasErrors($filter);
})->with([
    'foreign member' => ['member', fn () => User::factory()->create()->id],
    'foreign category' => ['category', fn () => Category::factory()->create()->id],
    'invalid month' => ['month', fn () => '2026-13'],
]);

test('a user without a household gets 403', function () {
    $user = User::factory()->create();
    $user->households()->detach();

    $this->actingAs($user->fresh())->get(route('transactions.index'))->assertForbidden();
});
