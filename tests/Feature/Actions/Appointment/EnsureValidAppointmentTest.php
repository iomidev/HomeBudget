<?php

use App\Actions\Appointment\EnsureValidAppointment;
use Carbon\CarbonImmutable;

it('accepts valid times', function (array $times) {
    expect(fn () => app(EnsureValidAppointment::class)->handle($times))
        ->not->toThrow(InvalidArgumentException::class);
})->with([
    'with an end' => [['starts_at' => CarbonImmutable::parse('2026-12-10 09:30'), 'ends_at' => CarbonImmutable::parse('2026-12-10 10:00'), 'all_day' => false]],
    'ending when it starts' => [['starts_at' => CarbonImmutable::parse('2026-12-10 09:30'), 'ends_at' => CarbonImmutable::parse('2026-12-10 09:30'), 'all_day' => false]],
    'without an end' => [['starts_at' => CarbonImmutable::parse('2026-12-10 09:30'), 'ends_at' => null, 'all_day' => false]],
    'all day' => [['starts_at' => CarbonImmutable::parse('2026-12-10'), 'ends_at' => null, 'all_day' => true]],
]);

it('refuses times that break a rule', function (array $times, string $message) {
    expect(fn () => app(EnsureValidAppointment::class)->handle($times))
        ->toThrow(InvalidArgumentException::class, $message);
})->with([
    'end before start' => [['starts_at' => CarbonImmutable::parse('2026-12-10 09:30'), 'ends_at' => CarbonImmutable::parse('2026-12-10 09:29'), 'all_day' => false], 'cannot end before it starts'],
    'all day not at midnight' => [['starts_at' => CarbonImmutable::parse('2026-12-10 00:01'), 'ends_at' => null, 'all_day' => true], 'starts at 00:00'],
    'all day with an end' => [['starts_at' => CarbonImmutable::parse('2026-12-10'), 'ends_at' => CarbonImmutable::parse('2026-12-10 23:59'), 'all_day' => true], 'has no end time'],
]);
