<?php

use App\Models\Appointment;
use App\Models\User;
use App\Notifications\AppointmentReminder;
use Illuminate\Contracts\Queue\ShouldQueue;

it('is queued and sent by mail', function () {
    $appointment = Appointment::factory()->create();
    $notification = new AppointmentReminder($appointment);

    expect($notification)->toBeInstanceOf(ShouldQueue::class)
        ->and($notification->via($appointment->user))->toBe(['mail'])
        ->and($notification->deleteWhenMissingModels)->toBeTrue();
});

it('names the appointment, its time, location and notes, and links to its month', function () {
    $user = User::factory()->create();
    $appointment = Appointment::factory()->ownedBy($user)->create([
        'title' => 'Dentist',
        'starts_at' => '2026-12-10 09:30',
        'ends_at' => '2026-12-10 10:15',
        'location' => 'Dr. Weber',
        'notes' => 'Bring the insurance card',
    ]);

    $mail = (new AppointmentReminder($appointment))->toMail($user);

    expect($mail->subject)->toBe('Reminder: Dentist')
        ->and($mail->introLines)->toBe([
            'This is a reminder of your appointment "Dentist".',
            'When: Thursday, 10 December 2026, 09:30–10:15',
            'Where: Dr. Weber',
            'Notes: Bring the insurance card',
        ])
        ->and($mail->actionText)->toBe('View appointments')
        ->and($mail->actionUrl)->toBe(route('appointments.index', ['month' => '2026-12']))
        ->and((string) $mail->render())->toContain('Dentist', 'Dr. Weber', 'View appointments');
});

it('says "all day" or only the start time, and leaves out an empty location and notes', function (array $attributes, string $when) {
    $user = User::factory()->create();
    $appointment = Appointment::factory()->ownedBy($user)->create([
        'title' => 'School trip',
        'location' => null,
        'notes' => null,
        ...$attributes,
    ]);

    expect((new AppointmentReminder($appointment))->toMail($user)->introLines)->toBe([
        'This is a reminder of your appointment "School trip".',
        "When: {$when}",
    ]);
})->with([
    'all day' => [['starts_at' => '2026-12-11 00:00', 'ends_at' => null, 'all_day' => true], 'Friday, 11 December 2026, all day'],
    'without an end' => [['starts_at' => '2026-12-11 08:00', 'ends_at' => null], 'Friday, 11 December 2026, 08:00'],
]);
