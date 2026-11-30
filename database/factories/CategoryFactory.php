<?php

namespace Database\Factories;

use App\Enums\CategoryType;
use App\Models\Category;
use App\Models\Household;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Category>
 */
class CategoryFactory extends Factory
{
    /**
     * Define the model's default state: a main expense category.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'household_id' => Household::factory(),
            'parent_id' => null,
            'name' => fake()->unique()->words(2, true),
            'type' => CategoryType::Expense,
            'archived_at' => null,
        ];
    }

    /**
     * Indicate that the category is for income.
     */
    public function income(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => CategoryType::Income,
        ]);
    }

    /**
     * Make the category a subcategory of the given main category, in the same
     * household and of the same type.
     */
    public function childOf(Category $parent): static
    {
        return $this->state(fn (array $attributes) => [
            'household_id' => $parent->household_id,
            'parent_id' => $parent->id,
            'type' => $parent->type,
        ]);
    }
}
