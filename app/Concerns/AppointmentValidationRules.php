<?php

namespace App\Concerns;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\ExcludeIf;

trait AppointmentValidationRules
{
    /**
     * Get the rules for adding or updating an appointment.
     *
     * - The appointment is on one day; an all-day appointment has no times.
     * - Otherwise a start time is required, and the optional end time
     *   is not before it.
     * - There is no user_id: an appointment always belongs to the acting
     *   user and keeps its user on update.
     *
     * @return array<string, array<int, ExcludeIf|ValidationRule|string>>
     */
    protected function appointmentRules(): array
    {
        $isAllDay = Rule::excludeIf(fn (): bool => $this->boolean('all_day'));

        return [
            'title' => ['required', 'string', 'max:255'],
            'date' => ['required', 'date_format:Y-m-d'],
            'all_day' => ['boolean'],
            'start_time' => [$isAllDay, 'required', 'date_format:H:i'],
            'end_time' => [$isAllDay, 'nullable', 'date_format:H:i', 'after_or_equal:start_time'],
            'location' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * Custom messages for the appointment rules.
     *
     * @return array<string, string>
     */
    protected function appointmentMessages(): array
    {
        return [
            'start_time.required' => __('Enter a start time or mark the appointment as all day.'),
            'end_time.after_or_equal' => __('The end time cannot be before the start time.'),
        ];
    }

    /**
     * The validated input in the shape the appointment actions expect, with
     * the date and times combined into starts_at and ends_at.
     *
     * Only for Form Requests using this trait.
     *
     * @return array{title: string, starts_at: CarbonImmutable, ends_at: CarbonImmutable|null, all_day: bool, location: string|null, notes: string|null}
     */
    public function appointmentData(): array
    {
        $validated = $this->safe();
        $date = $validated->string('date')->toString();
        $isAllDay = $validated->boolean('all_day');

        $startsAt = $isAllDay
            ? CarbonImmutable::createFromFormat('!Y-m-d', $date)
            : CarbonImmutable::createFromFormat('!Y-m-d H:i', $date.' '.$validated->string('start_time')->toString());

        $endsAt = ! $isAllDay && $validated->filled('end_time')
            ? CarbonImmutable::createFromFormat('!Y-m-d H:i', $date.' '.$validated->string('end_time')->toString())
            : null;

        return [
            'title' => $validated->string('title')->toString(),
            'starts_at' => $startsAt ?: abort(422),
            'ends_at' => $endsAt ?: null,
            'all_day' => $isAllDay,
            'location' => $validated->filled('location') ? $validated->string('location')->toString() : null,
            'notes' => $validated->filled('notes') ? $validated->string('notes')->toString() : null,
        ];
    }
}
