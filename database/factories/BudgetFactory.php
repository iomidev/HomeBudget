<?php

namespace Database\Factories;

use App\Models\Budget;
use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Budget>
 */
class BudgetFactory extends Factory
{
    /**
     * Define the model's default state: this month's budget for a new expense
     * category, in that category's household.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'category_id' => Category::factory(),
            'household_id' => fn (array $attributes) => Category::query()->whereKey($attributes['category_id'])->firstOrFail()->household_id,
            'month' => now()->startOfMonth()->toDateString(),
            'amount' => fake()->numberBetween(1_000, 100_000),
        ];
    }
}
