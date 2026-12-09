<?php

use App\Actions\Appointment\CreateAppointment;
use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\User;
use Carbon\CarbonImmutable;

it('adds an appointment of the member to the household', function () {
    $owner = User::factory()->create();
    $household = $owner->currentHousehold();
    $partner = User::factory()->hasAttached($household)->create(['role' => UserRole::Member]);

    $appointment = app(CreateAppointment::class)->handle($household, $partner, [
        'title' => 'Dentist',
        'starts_at' => CarbonImmutable::parse('2026-12-10 09:30'),
        'ends_at' => CarbonImmutable::parse('2026-12-10 10:15'),
        'all_day' => false,
        'location' => 'Dr. Weber',
        'notes' => null,
    ])->fresh();

    expect($appointment)
        ->household_id->toBe($household->id)
        ->user_id->toBe($partner->id)
        ->title->toBe('Dentist')
        ->all_day->toBeFalse()
        ->location->toBe('Dr. Weber')
        ->notes->toBeNull()
        ->and($appointment->starts_at->toDateTimeString())->toBe('2026-12-10 09:30:00')
        ->and($appointment->ends_at?->toDateTimeString())->toBe('2026-12-10 10:15:00');
});

it('adds an all-day appointment', function () {
    $user = User::factory()->create();

    $appointment = app(CreateAppointment::class)->handle($user->currentHousehold(), $user, [
        'title' => 'School trip',
        'starts_at' => CarbonImmutable::parse('2026-12-11'),
        'ends_at' => null,
        'all_day' => true,
        'location' => null,
        'notes' => null,
    ])->fresh();

    expect($appointment)
        ->all_day->toBeTrue()
        ->ends_at->toBeNull()
        ->and($appointment->starts_at->toDateTimeString())->toBe('2026-12-11 00:00:00');
});

it('refuses a user who is not a member of the household', function () {
    $user = User::factory()->create();
    $stranger = User::factory()->create();

    expect(fn () => app(CreateAppointment::class)->handle($user->currentHousehold(), $stranger, [
        'title' => 'Dentist',
        'starts_at' => CarbonImmutable::parse('2026-12-10 09:30'),
        'ends_at' => null,
        'all_day' => false,
        'location' => null,
        'notes' => null,
    ]))->toThrow(InvalidArgumentException::class, 'member of the household');

    expect(Appointment::query()->exists())->toBeFalse();
});

it('refuses times that break a rule', function (array $times) {
    $user = User::factory()->create();

    expect(fn () => app(CreateAppointment::class)->handle($user->currentHousehold(), $user, [
        'title' => 'Dentist',
        'location' => null,
        'notes' => null,
        ...$times,
    ]))->toThrow(InvalidArgumentException::class);

    expect(Appointment::query()->exists())->toBeFalse();
})->with([
    'end before start' => [['starts_at' => CarbonImmutable::parse('2026-12-10 09:30'), 'ends_at' => CarbonImmutable::parse('2026-12-10 09:00'), 'all_day' => false]],
    'all day not at midnight' => [['starts_at' => CarbonImmutable::parse('2026-12-10 09:30'), 'ends_at' => null, 'all_day' => true]],
    'all day with an end' => [['starts_at' => CarbonImmutable::parse('2026-12-10'), 'ends_at' => CarbonImmutable::parse('2026-12-10 12:00'), 'all_day' => true]],
]);
