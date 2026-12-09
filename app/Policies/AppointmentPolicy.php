<?php

namespace App\Policies;

use App\Models\Appointment;
use App\Models\User;

/**
 * Appointments belong to one member: every member of the household may see
 * all of its appointments, but only change or delete their own. Global
 * admins are allowed everything in Gate::before (AppServiceProvider).
 */
class AppointmentPolicy
{
    /**
     * A user with a household may list its appointments.
     */
    public function viewAny(User $user): bool
    {
        return $user->currentHousehold() !== null;
    }

    /**
     * Members of the appointment's household may view it.
     */
    public function view(User $user, Appointment $appointment): bool
    {
        return $this->belongsToUsersHousehold($user, $appointment);
    }

    /**
     * A user with a household may add their own appointments.
     */
    public function create(User $user): bool
    {
        return $user->currentHousehold() !== null;
    }

    /**
     * Only the appointment's own user may update it.
     */
    public function update(User $user, Appointment $appointment): bool
    {
        return $this->isOwnAppointment($user, $appointment);
    }

    /**
     * Only the appointment's own user may delete it.
     */
    public function delete(User $user, Appointment $appointment): bool
    {
        return $this->isOwnAppointment($user, $appointment);
    }

    /**
     * Determine whether the appointment belongs to the user's current household.
     */
    private function belongsToUsersHousehold(User $user, Appointment $appointment): bool
    {
        return $user->currentHousehold()?->id === $appointment->household_id;
    }

    /**
     * Determine whether the appointment is the user's own, in their current household.
     */
    private function isOwnAppointment(User $user, Appointment $appointment): bool
    {
        return $appointment->user_id === $user->id
            && $this->belongsToUsersHousehold($user, $appointment);
    }
}
