<?php

namespace App\Actions\Appointment;

use App\Models\Appointment;
use Carbon\CarbonImmutable;
use InvalidArgumentException;

final class UpdateAppointment
{
    public function __construct(private EnsureValidAppointment $ensureValidAppointment) {}

    /**
     * Change an appointment; it stays the appointment of the same user, in
     * the same household (neither user_id nor household_id is taken from the
     * input). Moving the start clears reminder_sent_at, so the reminder is
     * sent again for the new time.
     *
     * @param  array{title: string, starts_at: CarbonImmutable, ends_at: CarbonImmutable|null, all_day: bool, location: string|null, notes: string|null}  $input
     *
     * @throws InvalidArgumentException when the appointment's user is no longer a member of its household, or the times break a rule
     */
    public function handle(Appointment $appointment, array $input): Appointment
    {
        if (! $appointment->household->members()->whereKey($appointment->user_id)->exists()) {
            throw new InvalidArgumentException('The appointment must belong to a member of the household.');
        }

        $this->ensureValidAppointment->handle($input);

        $appointment->fill([
            'title' => $input['title'],
            'starts_at' => $input['starts_at'],
            'ends_at' => $input['ends_at'],
            'all_day' => $input['all_day'],
            'location' => $input['location'],
            'notes' => $input['notes'],
        ]);

        // A moved appointment gets its 24-hour reminder again.
        if ($appointment->isDirty('starts_at')) {
            $appointment->reminder_sent_at = null;
        }

        $appointment->save();

        return $appointment;
    }
}
