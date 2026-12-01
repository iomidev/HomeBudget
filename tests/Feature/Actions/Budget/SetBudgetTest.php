<?php

use App\Actions\Budget\SetBudget;
use App\Models\Budget;
use App\Models\Category;
use App\Models\Household;
use Carbon\CarbonImmutable;

beforeEach(function () {
    $this->household = Household::factory()->create();
    $this->supermarket = Category::factory()->for($this->household)->create();
    $this->december = CarbonImmutable::parse('2026-12-15');
});

it('creates the budget on the 1st of the month', function () {
    $budget = app(SetBudget::class)->handle($this->household, $this->supermarket, $this->december, 40000);

    expect($budget->household_id)->toBe($this->household->id)
        ->and($budget->category_id)->toBe($this->supermarket->id)
        ->and($budget->month->toDateString())->toBe('2026-12-01')
        ->and($budget->amount)->toBe(40000);
});

it('changes the existing budget of that month instead of adding a second one', function () {
    $action = app(SetBudget::class);
    $first = $action->handle($this->household, $this->supermarket, $this->december, 40000);

    $second = $action->handle($this->household, $this->supermarket, $this->december->startOfMonth(), 45000);

    expect($second->id)->toBe($first->id)
        ->and($second->fresh()->amount)->toBe(45000)
        ->and(Budget::count())->toBe(1);
});

it('removes the budget when the amount is null, and leaves other months alone', function () {
    $action = app(SetBudget::class);
    $action->handle($this->household, $this->supermarket, $this->december, 40000);
    $january = $action->handle($this->household, $this->supermarket, CarbonImmutable::parse('2027-01-01'), 40000);

    $result = $action->handle($this->household, $this->supermarket, $this->december, null);

    expect($result)->toBeNull()
        ->and(Budget::pluck('id')->all())->toBe([$january->id]);
});

it('refuses an income category, a category of another household, and an amount that is not positive', function (Closure $call, string $message) {
    expect(fn () => $call->call($this))->toThrow(InvalidArgumentException::class, $message);

    expect(Budget::count())->toBe(0);
})->with([
    'income category' => [
        fn () => app(SetBudget::class)->handle($this->household, Category::factory()->for($this->household)->income()->create(), $this->december, 1000),
        'Budgets can only be set for expense categories.',
    ],
    'foreign category' => [
        fn () => app(SetBudget::class)->handle($this->household, Category::factory()->create(), $this->december, 1000),
        'The category does not belong to the household.',
    ],
    'zero amount' => [
        fn () => app(SetBudget::class)->handle($this->household, $this->supermarket, $this->december, 0),
        'The budget must be greater than 0.',
    ],
]);
