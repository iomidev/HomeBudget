<?php

namespace App\Actions\Appointment;

use App\Models\Appointment;
use App\Models\Household;
use App\Models\User;
use Carbon\CarbonImmutable;
use InvalidArgumentException;

final class CreateAppointment
{
    public function __construct(private EnsureValidAppointment $ensureValidAppointment) {}

    /**
     * Add an appointment of $user, who must be a member of the household.
     *
     * @param  array{title: string, starts_at: CarbonImmutable, ends_at: CarbonImmutable|null, all_day: bool, location: string|null, notes: string|null}  $input
     *
     * @throws InvalidArgumentException when the user is not a member of the household, or the times break a rule
     */
    public function handle(Household $household, User $user, array $input): Appointment
    {
        if (! $household->members()->whereKey($user->id)->exists()) {
            throw new InvalidArgumentException('The appointment must belong to a member of the household.');
        }

        $this->ensureValidAppointment->handle($input);

        $appointment = new Appointment([
            'title' => $input['title'],
            'starts_at' => $input['starts_at'],
            'ends_at' => $input['ends_at'],
            'all_day' => $input['all_day'],
            'location' => $input['location'],
            'notes' => $input['notes'],
        ]);
        $appointment->household()->associate($household);
        $appointment->user()->associate($user);
        $appointment->save();

        return $appointment;
    }
}
