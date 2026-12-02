<?php

use App\Actions\Category\CreateCategory;
use App\Enums\CategoryType;
use App\Models\Category;
use App\Models\Household;

it('creates a main category in the household', function () {
    $household = Household::factory()->create();

    $category = app(CreateCategory::class)->handle($household, [
        'name' => 'Salary',
        'type' => CategoryType::Income,
        'parent_id' => null,
    ]);

    expect($category->household->is($household))->toBeTrue()
        ->and($category->name)->toBe('Salary')
        ->and($category->type)->toBe(CategoryType::Income)
        ->and($category->parent_id)->toBeNull();
});

it('creates a subcategory under the given parent', function () {
    $food = Category::factory()->create();

    $groceries = app(CreateCategory::class)->handle($food->household, [
        'name' => 'Groceries',
        'type' => CategoryType::Expense,
        'parent_id' => $food->id,
    ]);

    expect($groceries->parent->is($food))->toBeTrue();
});
