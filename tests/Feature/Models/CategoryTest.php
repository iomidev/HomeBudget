<?php

use App\Enums\CategoryType;
use App\Models\Category;
use App\Models\User;
use Illuminate\Database\QueryException;

it('links subcategories to their main category', function () {
    $food = Category::factory()->create(['name' => 'Food']);
    $groceries = Category::factory()->childOf($food)->create(['name' => 'Groceries']);

    expect($groceries->parent->is($food))->toBeTrue()
        ->and($food->children->pluck('id')->all())->toBe([$groceries->id])
        ->and($groceries->type)->toBe(CategoryType::Expense);
});

it('rejects two subcategories with the same name under one parent', function () {
    $food = Category::factory()->create();
    Category::factory()->childOf($food)->create(['name' => 'Groceries']);

    expect(fn () => Category::factory()->childOf($food)->create(['name' => 'Groceries']))
        ->toThrow(QueryException::class);
});

it('allows the same name in another household', function () {
    $food = Category::factory()->create(['name' => 'Food']);

    $otherFood = Category::factory()->create(['name' => 'Food']);

    expect($otherFood->household_id)->not->toBe($food->household_id);
});

it('deletes the subcategories together with their main category', function () {
    $food = Category::factory()->create();
    $groceries = Category::factory()->childOf($food)->create();

    $food->delete();

    $this->assertModelMissing($groceries);
});

it('is deleted together with its household', function () {
    $food = Category::factory()->create();
    $groceries = Category::factory()->childOf($food)->create();

    $food->household->delete();

    $this->assertModelMissing($food);
    $this->assertModelMissing($groceries);
});

it('is limited to the given household by forHousehold()', function () {
    $user = User::factory()->create();
    $own = Category::factory()->for($user->currentHousehold())->create();
    Category::factory()->create();

    expect(Category::forHousehold($user->currentHousehold())->pluck('id')->all())->toBe([$own->id]);
});
