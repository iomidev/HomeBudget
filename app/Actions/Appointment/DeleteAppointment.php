<?php

namespace App\Actions\Appointment;

use App\Models\Appointment;

final class DeleteAppointment
{
    /**
     * Delete the appointment. AppointmentPolicy::delete decides whether that is allowed.
     */
    public function handle(Appointment $appointment): void
    {
        $appointment->delete();
    }
}
