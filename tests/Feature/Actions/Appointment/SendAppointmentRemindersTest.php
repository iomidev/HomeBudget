<?php

use App\Actions\Appointment\SendAppointmentReminders;
use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\User;
use App\Notifications\AppointmentReminder;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    Notification::fake();
    $this->now = CarbonImmutable::parse('2026-12-09 10:00:00');
    $this->user = User::factory()->create();
});

/**
 * Create an appointment of $user starting at $startsAt.
 *
 * @param  array<string, mixed>  $attributes
 */
function appointmentStartingAt(User $user, string $startsAt, array $attributes = []): Appointment
{
    return Appointment::factory()->ownedBy($user)->create(['starts_at' => $startsAt, 'ends_at' => null, ...$attributes]);
}

it('reminds only the appointments starting within the next 24 hours', function () {
    $justStarted = appointmentStartingAt($this->user, '2026-12-09 10:00:00');
    $soon = appointmentStartingAt($this->user, '2026-12-09 10:00:01');
    $inExactly24Hours = appointmentStartingAt($this->user, '2026-12-10 10:00:00');
    $tooFar = appointmentStartingAt($this->user, '2026-12-10 10:00:01');
    $past = appointmentStartingAt($this->user, '2026-12-08 12:00:00');

    $sent = app(SendAppointmentReminders::class)->handle($this->now);

    expect($sent)->toBe(2)
        ->and($soon->fresh()->reminder_sent_at?->toDateTimeString())->toBe('2026-12-09 10:00:00')
        ->and($inExactly24Hours->fresh()->reminder_sent_at)->not->toBeNull()
        ->and($justStarted->fresh()->reminder_sent_at)->toBeNull()
        ->and($tooFar->fresh()->reminder_sent_at)->toBeNull()
        ->and($past->fresh()->reminder_sent_at)->toBeNull();

    Notification::assertSentToTimes($this->user, AppointmentReminder::class, 2);
    Notification::assertSentTo($this->user, AppointmentReminder::class, fn (AppointmentReminder $notification) => $notification->appointment->is($soon));
    Notification::assertSentTo($this->user, AppointmentReminder::class, fn (AppointmentReminder $notification) => $notification->appointment->is($inExactly24Hours));
});

it('reminds an all-day appointment from 00:00 the day before', function () {
    $tomorrow = Appointment::factory()->ownedBy($this->user)->allDay()->create(['starts_at' => '2026-12-10']);
    $dayAfter = Appointment::factory()->ownedBy($this->user)->allDay()->create(['starts_at' => '2026-12-11']);

    app(SendAppointmentReminders::class)->handle($this->now);

    Notification::assertSentTo($this->user, AppointmentReminder::class, fn (AppointmentReminder $notification) => $notification->appointment->is($tomorrow));
    Notification::assertNotSentTo($this->user, AppointmentReminder::class, fn (AppointmentReminder $notification) => $notification->appointment->is($dayAfter));
});

it('never sends a reminder twice', function () {
    appointmentStartingAt($this->user, '2026-12-09 18:00:00');
    appointmentStartingAt($this->user, '2026-12-09 19:00:00', ['reminder_sent_at' => '2026-12-08 19:00:00']);

    $action = app(SendAppointmentReminders::class);

    expect($action->handle($this->now))->toBe(1)
        ->and($action->handle($this->now->addMinutes(15)))->toBe(0);

    Notification::assertSentToTimes($this->user, AppointmentReminder::class, 1);
});

it('notifies only the appointment\'s own user, not the other members of the household', function () {
    $partner = User::factory()->hasAttached($this->user->currentHousehold())->create(['role' => UserRole::Member]);
    $stranger = User::factory()->create();
    appointmentStartingAt($partner, '2026-12-09 18:00:00');
    appointmentStartingAt($stranger, '2026-12-09 19:00:00');

    app(SendAppointmentReminders::class)->handle($this->now);

    Notification::assertSentToTimes($partner, AppointmentReminder::class, 1);
    Notification::assertSentToTimes($stranger, AppointmentReminder::class, 1);
    Notification::assertNotSentTo($this->user, AppointmentReminder::class);
});

it('reminds every due appointment, however many there are', function () {
    Appointment::factory()->count(250)->ownedBy($this->user)->create(['starts_at' => '2026-12-09 18:00:00', 'ends_at' => null]);

    expect(app(SendAppointmentReminders::class)->handle($this->now))->toBe(250)
        ->and(Appointment::query()->whereNull('reminder_sent_at')->exists())->toBeFalse();
});
