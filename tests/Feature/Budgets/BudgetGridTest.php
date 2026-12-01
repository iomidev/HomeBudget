<?php

use App\Enums\UserRole;
use App\Models\Budget;
use App\Models\Category;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo(now()->setDate(2026, 12, 15));
    $this->user = User::factory()->create();
    $this->household = $this->user->currentHousehold();
});

/**
 * Create a budget for $category in $month.
 */
function gridBudget(Category $category, string $month, int $amount): Budget
{
    return Budget::factory()->for($category)->create([
        'household_id' => $category->household_id,
        'month' => $month,
        'amount' => $amount,
    ]);
}

test('guests are redirected to the login page', function () {
    auth()->logout();

    $this->get(route('budgets.index'))->assertRedirect(route('login'));
});

describe('grid', function () {
    test('lists active expense categories, subcategories under their parent, with this month\'s amounts', function () {
        $food = Category::factory()->for($this->household)->create(['name' => 'Food']);
        $groceries = Category::factory()->childOf($food)->create(['name' => 'Groceries']);
        Category::factory()->childOf($food)->create(['name' => 'Old', 'archived_at' => now()]);
        $rent = Category::factory()->for($this->household)->create(['name' => 'Rent']);
        Category::factory()->for($this->household)->income()->create(['name' => 'Salary']);
        Category::factory()->create(['name' => 'Foreign']);
        gridBudget($groceries, '2026-12-01', 40000);
        gridBudget($rent, '2026-11-01', 90000);

        $this->actingAs($this->user)
            ->get(route('budgets.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('budgets/Index')
                ->where('month', '2026-12')
                ->where('previousMonth', '2026-11')
                ->where('rows', [
                    ['id' => $food->id, 'name' => 'Food', 'parent_name' => null, 'amount' => null],
                    ['id' => $groceries->id, 'name' => 'Groceries', 'parent_name' => 'Food', 'amount' => 40000],
                    ['id' => $rent->id, 'name' => 'Rent', 'parent_name' => null, 'amount' => null],
                ])
                ->where('canCopyFromPreviousMonth', true)
                ->where('currency', 'EUR'));
    });

    test('shows another month, and offers no copy when the previous month has no budgets', function () {
        $rent = Category::factory()->for($this->household)->create();
        gridBudget($rent, '2026-10-01', 90000);

        $this->actingAs($this->user)
            ->get(route('budgets.index', ['month' => '2026-10']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('month', '2026-10')
                ->where('rows.0.amount', 90000)
                ->where('canCopyFromPreviousMonth', false));
    });

    test('a user without a household gets 403', function () {
        $this->user->households()->detach();

        $this->actingAs($this->user->fresh())->get(route('budgets.index'))->assertForbidden();
    });
});

describe('setting a budget', function () {
    test('a member sets, changes and removes the budget of a category', function () {
        $member = User::factory()->hasAttached($this->household)->create(['role' => UserRole::Member]);
        $rent = Category::factory()->for($this->household)->create();
        $set = fn (?int $amount) => $this->actingAs($member)
            ->from(route('budgets.index'))
            ->put(route('budgets.update'), ['category_id' => $rent->id, 'month' => '2026-12', 'amount' => $amount]);

        $set(90000)->assertSessionHasNoErrors()->assertRedirect(route('budgets.index'));
        expect($rent->budgets()->sole()->amount)->toBe(90000);

        $set(95000);
        expect($rent->budgets()->sole()->amount)->toBe(95000);

        $set(null);
        expect($rent->budgets()->count())->toBe(0);
    });

    test('rejects an income category, a category of another household and an invalid amount', function (Closure $input, string $field) {
        $rent = Category::factory()->for($this->household)->create();

        $this->actingAs($this->user)
            ->put(route('budgets.update'), ['category_id' => $rent->id, 'month' => '2026-12', 'amount' => 1000, ...$input->call($this)])
            ->assertSessionHasErrors($field);

        expect(Budget::count())->toBe(0);
    })->with([
        'income category' => [fn () => ['category_id' => Category::factory()->for($this->household)->income()->create()->id], 'category_id'],
        'foreign category' => [fn () => ['category_id' => Category::factory()->create()->id], 'category_id'],
        'zero amount' => [fn () => ['amount' => 0], 'amount'],
        'decimal amount' => [fn () => ['amount' => '10.50'], 'amount'],
        'invalid month' => [fn () => ['month' => '2026-13'], 'month'],
    ]);
});

describe('copying', function () {
    test('copies last month\'s budgets without overwriting and reports how many', function () {
        $rent = Category::factory()->for($this->household)->create();
        $supermarket = Category::factory()->for($this->household)->create();
        gridBudget($rent, '2026-11-01', 90000);
        gridBudget($supermarket, '2026-11-01', 40000);
        $kept = gridBudget($supermarket, '2026-12-01', 55000);

        $this->actingAs($this->user)
            ->from(route('budgets.index'))
            ->post(route('budgets.copy'), ['month' => '2026-12'])
            ->assertRedirect(route('budgets.index'))
            ->assertInertiaFlash('toast', ['type' => 'success', 'message' => '1 budget copied.']);

        expect($rent->budgets()->whereDate('month', '2026-12-01')->value('amount'))->toBe(90000)
            ->and($kept->fresh()->amount)->toBe(55000);
    });

    test('never copies into or from another household', function () {
        $foreignCategory = Category::factory()->create();
        gridBudget($foreignCategory, '2026-11-01', 1000);

        $this->actingAs($this->user)->post(route('budgets.copy'), ['month' => '2026-12']);

        expect(Budget::count())->toBe(1);
    });
});
