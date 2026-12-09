<?php

use App\Enums\UserRole;
use App\Http\Requests\Appointment\AppointmentStoreRequest;
use App\Http\Requests\Appointment\AppointmentUpdateRequest;
use App\Models\Appointment;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Routing\Route;
use Illuminate\Validation\ValidationException;

/**
 * Resolve the Form Request $class for $user with $input, as the router would,
 * and run its authorization and validation.
 *
 * @template TRequest of FormRequest
 *
 * @param  class-string<TRequest>  $class
 * @param  array<string, mixed>  $input
 * @return TRequest
 */
function resolveAppointmentRequest(string $class, User $user, array $input, ?Appointment $appointment = null): FormRequest
{
    $request = $class::create('/appointments', 'POST', $input);
    $request->setContainer(app())->setRedirector(app('redirect'));
    $request->setUserResolver(fn () => $user);

    if ($appointment !== null) {
        $route = (new Route('PUT', 'appointments/{appointment}', []))->bind($request);
        $route->setParameter('appointment', $appointment);
        $request->setRouteResolver(fn () => $route);
    }

    $request->validateResolved();

    return $request;
}

/**
 * The validation errors for adding an appointment with $input, keyed by field.
 *
 * @param  array<string, mixed>  $input
 * @return array<string, array<int, string>>
 */
function appointmentErrors(User $user, array $input): array
{
    try {
        resolveAppointmentRequest(AppointmentStoreRequest::class, $user, $input);
    } catch (ValidationException $exception) {
        return $exception->errors();
    }

    return [];
}

/**
 * Valid input for a timed appointment.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function appointmentInput(array $overrides = []): array
{
    return [
        'title' => 'Dentist',
        'date' => '2026-12-10',
        'all_day' => '0',
        'start_time' => '09:30',
        'end_time' => '10:15',
        'location' => 'Dr. Weber',
        'notes' => 'Bring the insurance card',
        ...$overrides,
    ];
}

beforeEach(function () {
    $this->user = User::factory()->create();
});

it('combines the date and times into starts_at and ends_at in the app timezone', function () {
    $data = resolveAppointmentRequest(AppointmentStoreRequest::class, $this->user, appointmentInput())->appointmentData();

    expect($data)
        ->title->toBe('Dentist')
        ->all_day->toBeFalse()
        ->location->toBe('Dr. Weber')
        ->notes->toBe('Bring the insurance card')
        ->and($data['starts_at']->toDateTimeString())->toBe('2026-12-10 09:30:00')
        ->and($data['starts_at']->timezoneName)->toBe('Europe/Berlin')
        ->and($data['ends_at']?->toDateTimeString())->toBe('2026-12-10 10:15:00');
});

it('accepts an appointment without an end time, location or notes', function () {
    $data = resolveAppointmentRequest(AppointmentStoreRequest::class, $this->user, appointmentInput([
        'end_time' => null,
        'location' => '',
        'notes' => null,
    ]))->appointmentData();

    expect($data)
        ->ends_at->toBeNull()
        ->location->toBeNull()
        ->notes->toBeNull();
});

it('stores an all-day appointment at 00:00 without an end, ignoring any times sent', function () {
    $data = resolveAppointmentRequest(AppointmentStoreRequest::class, $this->user, appointmentInput([
        'all_day' => '1',
        'start_time' => 'not a time',
        'end_time' => '08:00',
    ]))->appointmentData();

    expect($data)
        ->all_day->toBeTrue()
        ->ends_at->toBeNull()
        ->and($data['starts_at']->toDateTimeString())->toBe('2026-12-10 00:00:00');
});

it('never accepts a user_id from the request', function () {
    $partner = User::factory()->hasAttached($this->user->currentHousehold())->create(['role' => UserRole::Member]);

    $request = resolveAppointmentRequest(AppointmentStoreRequest::class, $this->user, appointmentInput(['user_id' => $partner->id]));

    expect($request->validated())->not->toHaveKey('user_id')
        ->and($request->appointmentData())->not->toHaveKey('user_id');
});

it('requires a title, a date and, unless all day, a start time', function () {
    expect(appointmentErrors($this->user, appointmentInput(['title' => '', 'date' => null, 'start_time' => null])))
        ->toHaveKeys(['title', 'date', 'start_time'])
        ->and(appointmentErrors($this->user, appointmentInput(['start_time' => null]))['start_time'])
        ->toBe(['Enter a start time or mark the appointment as all day.']);
});

it('rejects malformed dates and times', function (string $field, string $value) {
    expect(appointmentErrors($this->user, appointmentInput([$field => $value])))->toHaveKey($field);
})->with([
    'date' => ['date', '10.12.2026'],
    'start time' => ['start_time', '9.30'],
    'end time' => ['end_time', '25:00'],
]);

it('accepts an end time equal to the start time', function () {
    expect(appointmentErrors($this->user, appointmentInput(['start_time' => '09:30', 'end_time' => '09:30'])))->toBe([]);
});

it('rejects an end time before the start time', function () {
    expect(appointmentErrors($this->user, appointmentInput(['start_time' => '09:30', 'end_time' => '09:29'])))
        ->toBe(['end_time' => ['The end time cannot be before the start time.']]);
});

it('limits the length of the text fields', function (string $field, int $length) {
    expect(appointmentErrors($this->user, appointmentInput([$field => str_repeat('a', $length)])))->toHaveKey($field);
})->with([
    'title' => ['title', 256],
    'location' => ['location', 256],
    'notes' => ['notes', 2001],
]);

it('does not let a user without a household add an appointment', function () {
    $this->user->households()->detach();

    expect(fn () => resolveAppointmentRequest(AppointmentStoreRequest::class, $this->user->fresh(), appointmentInput()))
        ->toThrow(AuthorizationException::class);
});

it('validates an update with the same rules', function () {
    $appointment = Appointment::factory()->ownedBy($this->user)->create();

    $data = resolveAppointmentRequest(AppointmentUpdateRequest::class, $this->user, appointmentInput(['all_day' => '1']), $appointment)->appointmentData();

    expect($data['starts_at']->toDateTimeString())->toBe('2026-12-10 00:00:00')
        ->and(fn () => resolveAppointmentRequest(AppointmentUpdateRequest::class, $this->user, appointmentInput(['end_time' => '09:00']), $appointment))
        ->toThrow(ValidationException::class);
});

it('does not let another member of the household update the appointment', function () {
    $partner = User::factory()->hasAttached($this->user->currentHousehold())->create(['role' => UserRole::Member]);
    $appointment = Appointment::factory()->ownedBy($partner)->create();

    expect(fn () => resolveAppointmentRequest(AppointmentUpdateRequest::class, $this->user, appointmentInput(), $appointment))
        ->toThrow(AuthorizationException::class);
});
