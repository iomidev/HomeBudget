<?php

use App\Actions\Category\UnarchiveCategory;
use App\Models\Category;

it('restores a main category together with its subcategories', function () {
    $food = Category::factory()->create(['archived_at' => now()]);
    $groceries = Category::factory()->childOf($food)->create(['archived_at' => now()]);

    app(UnarchiveCategory::class)->handle($food);

    expect($food->fresh()->archived_at)->toBeNull()
        ->and($groceries->fresh()->archived_at)->toBeNull();
});

it('restores a subcategory whose main category is active', function () {
    $food = Category::factory()->create();
    $groceries = Category::factory()->childOf($food)->create(['archived_at' => now()]);

    app(UnarchiveCategory::class)->handle($groceries);

    expect($groceries->fresh()->archived_at)->toBeNull();
});

it('refuses to restore a subcategory while its main category is archived', function () {
    $food = Category::factory()->create(['archived_at' => now()]);
    $groceries = Category::factory()->childOf($food)->create(['archived_at' => now()]);

    expect(fn () => app(UnarchiveCategory::class)->handle($groceries))
        ->toThrow(InvalidArgumentException::class, 'main category first');

    expect($groceries->fresh()->archived_at)->not->toBeNull();
});
