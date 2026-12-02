<?php

use App\Actions\Household\DeleteHousehold;
use App\Models\Budget;
use App\Models\Category;
use App\Models\User;
use Illuminate\Database\QueryException;

it('belongs to an expense category of its household and starts on the 1st of the month', function () {
    $budget = Budget::factory()->create();

    expect($budget->category->household_id)->toBe($budget->household_id)
        ->and($budget->month->day)->toBe(1)
        ->and($budget->amount)->toBeGreaterThan(0)
        ->and($budget->household->budgets()->pluck('id')->all())->toBe([$budget->id])
        ->and($budget->category->budgets()->pluck('id')->all())->toBe([$budget->id]);
});

it('allows only one budget per category and month', function () {
    $budget = Budget::factory()->create(['month' => '2026-12-01']);

    expect(fn () => Budget::factory()->for($budget->category)->create([
        'household_id' => $budget->household_id,
        'month' => '2026-12-01',
    ]))->toThrow(QueryException::class);
});

it('allows the same category in another month', function () {
    $budget = Budget::factory()->create(['month' => '2026-12-01']);

    $next = Budget::factory()->for($budget->category)->create([
        'household_id' => $budget->household_id,
        'month' => '2027-01-01',
    ]);

    $this->assertModelExists($next);
});

it('rejects a month that does not start on the 1st', function () {
    expect(fn () => Budget::factory()->create(['month' => '2026-12-15']))
        ->toThrow(QueryException::class, 'budgets_month_first_day');
});

it('rejects an amount that is not positive', function (int $amount) {
    expect(fn () => Budget::factory()->create(['amount' => $amount]))
        ->toThrow(QueryException::class, 'budgets_amount_positive');
})->with([
    'zero' => 0,
    'negative' => -100,
]);

it('is deleted together with its category or its household', function (string $parent) {
    $budget = Budget::factory()->create();

    $parent === 'category' ? $budget->category->delete() : $budget->household->delete();

    $this->assertModelMissing($budget);
})->with(['category', 'household']);

it('does not stop deleting a household whose categories have budgets', function () {
    $owner = User::factory()->create();
    $food = Category::factory()->for($owner->currentHousehold())->create();
    $groceries = Category::factory()->childOf($food)->create();
    $budget = Budget::factory()->for($groceries)->create(['household_id' => $owner->currentHousehold()->id]);

    app(DeleteHousehold::class)->handle($owner->currentHousehold());

    $this->assertModelMissing($budget);
});

it('is limited to the given household by forHousehold()', function () {
    $own = Budget::factory()->create();
    Budget::factory()->create();

    expect(Budget::forHousehold($own->household)->pluck('id')->all())->toBe([$own->id]);
});
