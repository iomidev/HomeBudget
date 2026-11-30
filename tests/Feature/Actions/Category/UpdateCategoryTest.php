<?php

use App\Actions\Category\UpdateCategory;
use App\Enums\CategoryType;
use App\Models\Category;

it('renames the category and moves it under another parent', function () {
    $food = Category::factory()->create();
    $snacks = Category::factory()->for($food->household)->create(['name' => 'Snacks']);

    app(UpdateCategory::class)->handle($snacks, [
        'name' => 'Sweets',
        'type' => CategoryType::Expense,
        'parent_id' => $food->id,
    ]);

    $snacks->refresh();

    expect($snacks->name)->toBe('Sweets')
        ->and($snacks->parent_id)->toBe($food->id);
});
