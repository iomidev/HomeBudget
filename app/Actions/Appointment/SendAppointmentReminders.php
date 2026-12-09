<?php

namespace App\Actions\Appointment;

use App\Models\Appointment;
use App\Notifications\AppointmentReminder;
use Carbon\CarbonImmutable;

final class SendAppointmentReminders
{
    /**
     * Email each appointment's user a reminder for their appointments that
     * start within 24 hours after $now, have not started yet and were not
     * reminded before. Returns the number of reminders sent.
     *
     * Each appointment is claimed with a conditional update before its user
     * is notified, so overlapping runs never send the same reminder twice.
     */
    public function handle(CarbonImmutable $now): int
    {
        $sent = 0;

        Appointment::dueForReminder($now)
            ->with('user')
            // By id, not offset: claiming a reminder removes the row from this query.
            ->lazyById()
            ->each(function (Appointment $appointment) use ($now, &$sent): void {
                $claimed = Appointment::query()
                    ->whereKey($appointment->id)
                    ->whereNull('reminder_sent_at')
                    ->update(['reminder_sent_at' => $now]);

                if ($claimed === 0) {
                    return;
                }

                $appointment->user->notify(new AppointmentReminder($appointment));
                $sent++;
            });

        return $sent;
    }
}
