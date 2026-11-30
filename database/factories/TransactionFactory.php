<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Transaction>
 */
class TransactionFactory extends Factory
{
    /**
     * Define the model's default state: an expense of a member of a household,
     * entered by that member, in one of the household's categories.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'household_id' => fn (array $attributes) => User::query()->whereKey($attributes['user_id'])->firstOrFail()->currentHousehold()?->id,
            'category_id' => fn (array $attributes) => Category::factory()->state(['household_id' => $attributes['household_id']]),
            'date' => fake()->dateTimeBetween('-3 months')->format('Y-m-d'),
            'amount' => -fake()->numberBetween(100, 50_000),
            'description' => fake()->optional()->sentence(3),
            'created_by' => fn (array $attributes) => $attributes['user_id'],
        ];
    }
}
