<?php

use App\Actions\Appointment\UpdateAppointment;
use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\User;
use Carbon\CarbonImmutable;

it('changes the appointment and keeps its user and household', function () {
    $owner = User::factory()->create();
    $partner = User::factory()->hasAttached($owner->currentHousehold())->create(['role' => UserRole::Member]);
    $appointment = Appointment::factory()->ownedBy($partner)->create(['title' => 'Dentist']);

    app(UpdateAppointment::class)->handle($appointment, [
        'title' => 'Car service',
        'starts_at' => CarbonImmutable::parse('2026-12-12'),
        'ends_at' => null,
        'all_day' => true,
        'location' => 'Garage',
        'notes' => 'Winter tyres',
    ]);

    $appointment->refresh();

    expect($appointment)
        ->user_id->toBe($partner->id)
        ->household_id->toBe($owner->currentHousehold()->id)
        ->title->toBe('Car service')
        ->all_day->toBeTrue()
        ->ends_at->toBeNull()
        ->location->toBe('Garage')
        ->notes->toBe('Winter tyres')
        ->and($appointment->starts_at->toDateTimeString())->toBe('2026-12-12 00:00:00');
});

it('leaves the appointment unchanged when the times break a rule', function () {
    $appointment = Appointment::factory()->create(['title' => 'Dentist']);

    expect(fn () => app(UpdateAppointment::class)->handle($appointment, [
        'title' => 'Car service',
        'starts_at' => CarbonImmutable::parse('2026-12-12 10:00'),
        'ends_at' => CarbonImmutable::parse('2026-12-12 09:00'),
        'all_day' => false,
        'location' => null,
        'notes' => null,
    ]))->toThrow(InvalidArgumentException::class);

    expect($appointment->fresh()->title)->toBe('Dentist');
});

it('refuses an appointment whose user is no longer a member of its household', function () {
    $owner = User::factory()->create();
    $partner = User::factory()->hasAttached($owner->currentHousehold())->create(['role' => UserRole::Member]);
    $appointment = Appointment::factory()->ownedBy($partner)->create(['title' => 'Dentist']);
    $partner->households()->detach();

    expect(fn () => app(UpdateAppointment::class)->handle($appointment, [
        'title' => 'Car service',
        'starts_at' => CarbonImmutable::parse('2026-12-12 10:00'),
        'ends_at' => null,
        'all_day' => false,
        'location' => null,
        'notes' => null,
    ]))->toThrow(InvalidArgumentException::class, 'member of the household');

    expect($appointment->fresh()->title)->toBe('Dentist');
});

it('clears the sent reminder when the start moves, and keeps it otherwise', function (string $startsAt, bool $cleared) {
    $appointment = Appointment::factory()->create([
        'starts_at' => '2026-12-10 09:30',
        'ends_at' => null,
        'reminder_sent_at' => '2026-12-09 10:00',
    ]);

    app(UpdateAppointment::class)->handle($appointment, [
        'title' => 'Renamed',
        'starts_at' => CarbonImmutable::parse($startsAt),
        'ends_at' => null,
        'all_day' => false,
        'location' => null,
        'notes' => null,
    ]);

    expect($appointment->fresh()->reminder_sent_at === null)->toBe($cleared);
})->with([
    'moved' => ['2026-12-11 09:30', true],
    'same start' => ['2026-12-10 09:30', false],
]);
