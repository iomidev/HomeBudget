<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\Household;
use App\Models\Transfer;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Transfer>
 */
class TransferFactory extends Factory
{
    /**
     * Define the model's default state: a member of the sender's household
     * receives money from the sender, who also entered the transfer.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'from_user_id' => User::factory(),
            'household_id' => fn (array $attributes) => User::query()->whereKey($attributes['from_user_id'])->firstOrFail()->currentHousehold()?->id,
            'to_user_id' => fn (array $attributes) => User::factory()
                ->hasAttached(Household::query()->whereKey($attributes['household_id'])->firstOrFail())
                ->state(['role' => UserRole::Member]),
            'amount' => fake()->numberBetween(100, 100_000),
            'date' => fake()->dateTimeBetween('-3 months')->format('Y-m-d'),
            'description' => fake()->optional()->sentence(3),
            'created_by' => fn (array $attributes) => $attributes['from_user_id'],
        ];
    }

    /**
     * Send the money from $sender to $receiver, in the sender's household,
     * entered by the sender.
     */
    public function between(User $sender, User $receiver): static
    {
        return $this->state(fn (array $attributes) => [
            'from_user_id' => $sender->id,
            'household_id' => $sender->currentHousehold()?->id,
            'to_user_id' => $receiver->id,
            'created_by' => $sender->id,
        ]);
    }
}
