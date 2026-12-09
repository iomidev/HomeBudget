<?php

namespace Database\Factories;

use App\Models\Appointment;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Appointment>
 */
class AppointmentFactory extends Factory
{
    /**
     * Define the model's default state: a one-hour appointment of a user, in
     * that user's household.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startsAt = fake()->dateTimeBetween('-1 month', '+1 month')->setTime(fake()->numberBetween(8, 18), 0);

        return [
            'user_id' => User::factory(),
            'household_id' => fn (array $attributes) => User::query()->whereKey($attributes['user_id'])->firstOrFail()->currentHousehold()?->id,
            'title' => fake()->randomElement(['Dentist', 'Parent-teacher meeting', 'Car service', 'Haircut', 'Doctor']),
            'starts_at' => $startsAt,
            'ends_at' => fn (array $attributes) => CarbonImmutable::parse($attributes['starts_at'])->addHour(),
            'all_day' => false,
            'location' => fake()->optional()->city(),
            'notes' => fake()->optional()->sentence(),
        ];
    }

    /**
     * Make the appointment $user's, in the user's household.
     */
    public function ownedBy(User $user): static
    {
        return $this->state(fn (array $attributes) => [
            'user_id' => $user->id,
            'household_id' => $user->currentHousehold()?->id,
        ]);
    }

    /**
     * Make the appointment last the whole day: it starts at 00:00 and has no end.
     */
    public function allDay(): static
    {
        return $this->state(fn (array $attributes) => [
            'starts_at' => CarbonImmutable::parse($attributes['starts_at'])->startOfDay(),
            'ends_at' => null,
            'all_day' => true,
        ]);
    }
}
