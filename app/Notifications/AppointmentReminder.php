<?php

namespace App\Notifications;

use App\Models\Appointment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Lang;

/**
 * Reminds a member of their own appointment, about 24 hours before it starts
 * (SendAppointmentReminders). Queued; dropped if the appointment is deleted
 * before the queue sends it.
 */
class AppointmentReminder extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * Delete the queued job instead of failing when the appointment is gone.
     */
    public bool $deleteWhenMissingModels = true;

    public function __construct(public Appointment $appointment) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $appointment = $this->appointment;

        $message = (new MailMessage)
            ->subject(Lang::get('Reminder: :title', ['title' => $appointment->title]))
            ->line(Lang::get('This is a reminder of your appointment ":title".', ['title' => $appointment->title]))
            ->line(Lang::get('When: :when', ['when' => $this->when()]));

        if ($appointment->location !== null) {
            $message->line(Lang::get('Where: :location', ['location' => $appointment->location]));
        }

        if ($appointment->notes !== null) {
            $message->line(Lang::get('Notes: :notes', ['notes' => $appointment->notes]));
        }

        return $message->action(
            Lang::get('View appointments'),
            route('appointments.index', ['month' => $appointment->starts_at->format('Y-m')]),
        );
    }

    /**
     * The appointment's date and time, e.g. "Thursday, 10 December 2026,
     * 09:30–10:15" or "Thursday, 10 December 2026, all day".
     */
    private function when(): string
    {
        $appointment = $this->appointment;
        $date = $appointment->starts_at->translatedFormat('l, j F Y');

        if ($appointment->all_day) {
            return $date.', '.Lang::get('all day');
        }

        $time = $appointment->starts_at->format('H:i');

        if ($appointment->ends_at !== null) {
            $time .= '–'.$appointment->ends_at->format('H:i');
        }

        return $date.', '.$time;
    }
}
