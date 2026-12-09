<?php

use App\Models\Appointment;
use App\Notifications\AppointmentReminder;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Notification;

it('sends the reminders that are due and reports how many', function () {
    Notification::fake();
    $this->travelTo(now()->setDate(2026, 12, 9)->setTime(10, 0));
    $due = Appointment::factory()->create(['starts_at' => '2026-12-10 09:00', 'ends_at' => null]);
    Appointment::factory()->create(['starts_at' => '2026-12-11 09:00', 'ends_at' => null]);

    $this->artisan('appointments:send-reminders')
        ->expectsOutputToContain('1 appointment reminder sent.')
        ->assertSuccessful();

    Notification::assertSentTo($due->user, AppointmentReminder::class);
    Notification::assertSentTimes(AppointmentReminder::class, 1);
});

it('is scheduled every 15 minutes without overlapping runs', function () {
    $event = collect(app(Schedule::class)->events())
        ->first(fn (Event $event) => str_contains((string) $event->command, 'appointments:send-reminders'));

    expect($event)->not->toBeNull()
        ->and($event->expression)->toBe('*/15 * * * *')
        ->and($event->withoutOverlapping)->toBeTrue();
});
