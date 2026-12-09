<?php

use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\User;
use Carbon\CarbonImmutable;

it('belongs to a user in the user\'s household', function () {
    $appointment = Appointment::factory()->create();

    expect($appointment->user->currentHousehold()?->is($appointment->household))->toBeTrue()
        ->and($appointment->ends_at?->greaterThan($appointment->starts_at))->toBeTrue()
        ->and($appointment->all_day)->toBeFalse();
});

it('casts the times to dates in the app timezone and all_day to a boolean', function () {
    $appointment = Appointment::factory()->create(['starts_at' => '2026-12-10 09:30:00', 'ends_at' => null]);

    expect($appointment->fresh())
        ->starts_at->toBeInstanceOf(CarbonImmutable::class)
        ->starts_at->toDateTimeString()->toBe('2026-12-10 09:30:00')
        ->starts_at->timezoneName->toBe('Europe/Berlin')
        ->ends_at->toBeNull()
        ->all_day->toBeBool();
});

it('gives the appointment to the given member with ownedBy()', function () {
    $owner = User::factory()->create();
    $partner = User::factory()->hasAttached($owner->currentHousehold())->create(['role' => UserRole::Member]);

    $appointment = Appointment::factory()->ownedBy($partner)->create();

    expect($appointment->user_id)->toBe($partner->id)
        ->and($appointment->household_id)->toBe($owner->currentHousehold()->id)
        ->and($partner->appointments()->pluck('id')->all())->toBe([$appointment->id])
        ->and($owner->appointments()->exists())->toBeFalse()
        ->and($owner->currentHousehold()->appointments()->pluck('id')->all())->toBe([$appointment->id]);
});

it('starts an all-day appointment at midnight without an end', function () {
    $appointment = Appointment::factory()->allDay()->create();

    expect($appointment->fresh())
        ->all_day->toBeTrue()
        ->starts_at->format('H:i:s')->toBe('00:00:00')
        ->ends_at->toBeNull();
});

it('is limited to the given household by forHousehold()', function () {
    $own = Appointment::factory()->create();
    Appointment::factory()->create();

    expect(Appointment::forHousehold($own->household)->pluck('id')->all())->toBe([$own->id]);
});

it('is limited to appointments starting in the month by inMonth()', function () {
    $user = User::factory()->create();
    $at = fn (string $startsAt) => Appointment::factory()->ownedBy($user)->create(['starts_at' => $startsAt, 'ends_at' => null])->id;

    $at('2026-11-30 23:59:59');
    $first = $at('2026-12-01 00:00:00');
    $last = $at('2026-12-31 23:59:59');
    $at('2027-01-01 00:00:00');

    expect(Appointment::inMonth(CarbonImmutable::parse('2026-12-15'))->orderBy('starts_at')->pluck('id')->all())
        ->toBe([$first, $last]);
});

it('is limited to one member by forMember(), or everyone for null', function () {
    $owner = User::factory()->create();
    $partner = User::factory()->hasAttached($owner->currentHousehold())->create(['role' => UserRole::Member]);
    $ownersAppointment = Appointment::factory()->ownedBy($owner)->create();
    $partnersAppointment = Appointment::factory()->ownedBy($partner)->create();

    expect(Appointment::forMember($partner->id)->pluck('id')->all())->toBe([$partnersAppointment->id])
        ->and(Appointment::forMember(null)->orderBy('id')->pluck('id')->all())->toBe([$ownersAppointment->id, $partnersAppointment->id]);
});

it('is limited to today and the following days by upcoming()', function () {
    $user = User::factory()->create();
    $at = fn (string $startsAt) => Appointment::factory()->ownedBy($user)->create(['starts_at' => $startsAt, 'ends_at' => null])->id;

    $at('2026-12-08 23:59:59');
    $earlierToday = $at('2026-12-09 08:00:00');
    $lastDay = $at('2026-12-16 23:59:59');
    $at('2026-12-17 00:00:00');

    expect(Appointment::upcoming(CarbonImmutable::parse('2026-12-09 15:00:00'), 7)->orderBy('starts_at')->pluck('id')->all())
        ->toBe([$earlierToday, $lastDay]);
});
