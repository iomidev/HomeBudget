<?php

use App\Concerns\CategoryValidationRules;
use App\Models\Category;
use App\Models\Household;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\MessageBag;

/**
 * Validate category input with the trait's rules and return the errors.
 *
 * @param  array<string, mixed>  $data
 */
function categoryErrors(Household $household, array $data, ?Category $category = null): MessageBag
{
    $rules = new class
    {
        use CategoryValidationRules {
            categoryRules as public;
        }
    };

    return Validator::make($data, $rules->categoryRules($household, $data, $category))->errors();
}

describe('creating', function () {
    it('accepts a main category and a subcategory of the same type', function () {
        $household = Household::factory()->create();
        $food = Category::factory()->for($household)->create();

        expect(categoryErrors($household, ['name' => 'Salary', 'type' => 'income'])->all())->toBe([])
            ->and(categoryErrors($household, ['name' => 'Groceries', 'type' => 'expense', 'parent_id' => $food->id])->all())->toBe([]);
    });

    it('rejects a subcategory as a parent, so there are at most two levels', function () {
        $household = Household::factory()->create();
        $groceries = Category::factory()->childOf(Category::factory()->for($household)->create())->create();

        expect(categoryErrors($household, ['name' => 'Organic', 'type' => 'expense', 'parent_id' => $groceries->id])->keys())
            ->toBe(['parent_id']);
    });

    it('requires a subcategory to have the same type as its parent', function () {
        $household = Household::factory()->create();
        $food = Category::factory()->for($household)->create();

        expect(categoryErrors($household, ['name' => 'Bonus', 'type' => 'income', 'parent_id' => $food->id])->first('parent_id'))
            ->toBe('A subcategory must have the same type as its main category.');
    });

    it('rejects a parent from another household', function () {
        $household = Household::factory()->create();
        $foreignFood = Category::factory()->create();

        expect(categoryErrors($household, ['name' => 'Groceries', 'type' => 'expense', 'parent_id' => $foreignFood->id])->keys())
            ->toBe(['parent_id']);
    });

    it('requires main category names to be unique within the household, case-insensitively', function () {
        $household = Household::factory()->create();
        Category::factory()->for($household)->create(['name' => 'Food']);

        expect(categoryErrors($household, ['name' => 'food', 'type' => 'expense'])->keys())->toBe(['name']);
    });

    it('lets a main category reuse a name from another household', function () {
        $household = Household::factory()->create();
        Category::factory()->create(['name' => 'Food']);

        expect(categoryErrors($household, ['name' => 'Food', 'type' => 'expense'])->all())->toBe([]);
    });

    it('requires subcategory names to be unique per parent but lets them repeat under another parent', function () {
        $household = Household::factory()->create();
        $food = Category::factory()->for($household)->create();
        $holiday = Category::factory()->for($household)->create();
        Category::factory()->childOf($food)->create(['name' => 'Restaurants']);

        expect(categoryErrors($household, ['name' => 'Restaurants', 'type' => 'expense', 'parent_id' => $food->id])->keys())->toBe(['name'])
            ->and(categoryErrors($household, ['name' => 'Restaurants', 'type' => 'expense', 'parent_id' => $holiday->id])->all())->toBe([]);
    });

    it('requires name and type, and the type to be income or expense', function () {
        $household = Household::factory()->create();

        expect(categoryErrors($household, ['name' => '', 'type' => 'savings'])->keys())->toBe(['name', 'type']);
    });
});

describe('updating', function () {
    it('lets a category keep its own name', function () {
        $food = Category::factory()->create(['name' => 'Food']);

        expect(categoryErrors($food->household, ['name' => 'Food', 'type' => 'expense'], $food)->all())->toBe([]);
    });

    it('rejects a category as its own parent', function () {
        $food = Category::factory()->create();

        expect(categoryErrors($food->household, ['name' => $food->name, 'type' => 'expense', 'parent_id' => $food->id], $food)->first('parent_id'))
            ->toBe('A category cannot be its own parent.');
    });

    it('does not let a category with subcategories become a subcategory', function () {
        $food = Category::factory()->create();
        Category::factory()->childOf($food)->create();
        $holiday = Category::factory()->for($food->household)->create();

        expect(categoryErrors($food->household, ['name' => $food->name, 'type' => 'expense', 'parent_id' => $holiday->id], $food)->first('parent_id'))
            ->toBe('A category with subcategories cannot become a subcategory.');
    });

    it('does not let a category with subcategories change its type', function () {
        $food = Category::factory()->create();
        Category::factory()->childOf($food)->create();

        expect(categoryErrors($food->household, ['name' => $food->name, 'type' => 'income'], $food)->first('type'))
            ->toBe('The type of a category with subcategories cannot be changed.');
    });

    it('lets a category without subcategories change its type', function () {
        $food = Category::factory()->create();

        expect(categoryErrors($food->household, ['name' => $food->name, 'type' => 'income'], $food)->all())->toBe([]);
    });
});
