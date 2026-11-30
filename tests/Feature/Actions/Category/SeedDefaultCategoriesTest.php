<?php

use App\Actions\Category\SeedDefaultCategories;
use App\Enums\CategoryType;
use App\Models\Household;

it('gives the household Salary as income and Rent and Supermarket as expense main categories', function () {
    $household = Household::factory()->create();

    app(SeedDefaultCategories::class)->handle($household);

    expect($household->categories()->orderBy('name')->get()->map->only(['name', 'type', 'parent_id'])->all())->toEqual([
        ['name' => 'Rent', 'type' => CategoryType::Expense, 'parent_id' => null],
        ['name' => 'Salary', 'type' => CategoryType::Income, 'parent_id' => null],
        ['name' => 'Supermarket', 'type' => CategoryType::Expense, 'parent_id' => null],
    ]);
});

it('does not duplicate defaults when run again', function () {
    $household = Household::factory()->create();
    $action = app(SeedDefaultCategories::class);

    $action->handle($household);
    $action->handle($household);

    expect($household->categories()->count())->toBe(3);
});

it('only seeds the given household', function () {
    $household = Household::factory()->create();
    $otherHousehold = Household::factory()->create();

    app(SeedDefaultCategories::class)->handle($household);

    expect($otherHousehold->categories()->count())->toBe(0);
});
