<?php

namespace App\Actions\Appointment;

use Carbon\CarbonImmutable;
use InvalidArgumentException;

final class EnsureValidAppointment
{
    /**
     * Check the rules every appointment must follow, whoever calls the
     * actions: an all-day appointment starts at 00:00 and has no end, and an
     * end is never before the start.
     *
     * @param  array{starts_at: CarbonImmutable, ends_at: CarbonImmutable|null, all_day: bool}  $input
     *
     * @throws InvalidArgumentException when a rule is broken
     */
    public function handle(array $input): void
    {
        if ($input['all_day'] && ($input['ends_at'] !== null || ! $input['starts_at']->eq($input['starts_at']->startOfDay()))) {
            throw new InvalidArgumentException('An all-day appointment starts at 00:00 and has no end time.');
        }

        if ($input['ends_at'] !== null && $input['ends_at']->lt($input['starts_at'])) {
            throw new InvalidArgumentException('The appointment cannot end before it starts.');
        }
    }
}
