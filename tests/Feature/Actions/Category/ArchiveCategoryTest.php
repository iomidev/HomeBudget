<?php

use App\Actions\Category\ArchiveCategory;
use App\Models\Category;

it('archives a subcategory on its own', function () {
    $food = Category::factory()->create();
    $groceries = Category::factory()->childOf($food)->create();

    app(ArchiveCategory::class)->handle($groceries);

    expect($groceries->fresh()->archived_at)->not->toBeNull()
        ->and($food->fresh()->archived_at)->toBeNull();
});

it('archives a main category together with its subcategories', function () {
    $food = Category::factory()->create();
    $groceries = Category::factory()->childOf($food)->create();

    app(ArchiveCategory::class)->handle($food);

    expect($food->fresh()->archived_at)->not->toBeNull()
        ->and($groceries->fresh()->archived_at)->not->toBeNull();
});

it('keeps the original date of a subcategory that was archived earlier', function () {
    $food = Category::factory()->create();
    $earlier = now()->subMonth()->startOfSecond();
    $groceries = Category::factory()->childOf($food)->create(['archived_at' => $earlier]);

    app(ArchiveCategory::class)->handle($food);

    expect($groceries->fresh()->archived_at->equalTo($earlier))->toBeTrue();
});
