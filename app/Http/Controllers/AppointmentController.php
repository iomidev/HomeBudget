<?php

namespace App\Http\Controllers;

use App\Actions\Appointment\CreateAppointment;
use App\Actions\Appointment\DeleteAppointment;
use App\Actions\Appointment\UpdateAppointment;
use App\Http\Requests\Appointment\AppointmentDestroyRequest;
use App\Http\Requests\Appointment\AppointmentIndexRequest;
use App\Http\Requests\Appointment\AppointmentStoreRequest;
use App\Http\Requests\Appointment\AppointmentUpdateRequest;
use App\Models\Appointment;
use App\Models\Household;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class AppointmentController extends Controller
{
    /**
     * List the household's appointments of a month in date order, optionally
     * for one member. Every member sees all of them; only their own can be
     * edited or deleted.
     */
    public function index(AppointmentIndexRequest $request): Response
    {
        $household = $request->household();
        $filters = $request->filters();
        $user = $request->user();

        $appointments = Appointment::forHousehold($household)
            ->inMonth($filters['month'])
            ->forMember($filters['user_id'])
            ->with('user')
            ->orderBy('starts_at')
            ->orderBy('id')
            ->paginate(25)
            ->withQueryString()
            ->through(fn (Appointment $appointment) => [
                'id' => $appointment->id,
                'title' => $appointment->title,
                'date' => $appointment->starts_at->toDateString(),
                'all_day' => $appointment->all_day,
                'start_time' => $appointment->all_day ? null : $appointment->starts_at->format('H:i'),
                'end_time' => $appointment->ends_at?->format('H:i'),
                'location' => $appointment->location,
                'notes' => $appointment->notes,
                'member' => $appointment->user->name,
                'can_update' => $user->can('update', $appointment),
                'can_delete' => $user->can('delete', $appointment),
            ]);

        return Inertia::render('appointments/Index', [
            'appointments' => $appointments,
            'filters' => [
                'month' => $filters['month']->format('Y-m'),
                'member' => $filters['user_id'],
            ],
            'members' => $this->memberOptions($household),
        ]);
    }

    /**
     * Show the form for adding one of the user's own appointments.
     */
    public function create(): Response
    {
        Gate::authorize('create', Appointment::class);

        return Inertia::render('appointments/Create', [
            'defaults' => [
                'date' => now()->toDateString(),
            ],
        ]);
    }

    /**
     * Add an appointment of the acting user.
     */
    public function store(AppointmentStoreRequest $request, CreateAppointment $createAppointment): RedirectResponse
    {
        $appointment = $createAppointment->handle($request->household(), $request->user(), $request->appointmentData());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Appointment added.')]);

        return to_route('appointments.index', ['month' => $appointment->starts_at->format('Y-m')]);
    }

    /**
     * Show the form for editing one of the user's own appointments.
     */
    public function edit(Appointment $appointment): Response
    {
        Gate::authorize('update', $appointment);

        return Inertia::render('appointments/Edit', [
            'appointment' => [
                'id' => $appointment->id,
                'title' => $appointment->title,
                'date' => $appointment->starts_at->toDateString(),
                'all_day' => $appointment->all_day,
                'start_time' => $appointment->all_day ? null : $appointment->starts_at->format('H:i'),
                'end_time' => $appointment->ends_at?->format('H:i'),
                'location' => $appointment->location,
                'notes' => $appointment->notes,
            ],
        ]);
    }

    /**
     * Update one of the user's own appointments.
     */
    public function update(AppointmentUpdateRequest $request, Appointment $appointment, UpdateAppointment $updateAppointment): RedirectResponse
    {
        $updateAppointment->handle($appointment, $request->appointmentData());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Appointment updated.')]);

        return to_route('appointments.index', ['month' => $appointment->starts_at->format('Y-m')]);
    }

    /**
     * Delete one of the user's own appointments.
     */
    public function destroy(AppointmentDestroyRequest $request, Appointment $appointment, DeleteAppointment $deleteAppointment): RedirectResponse
    {
        $deleteAppointment->handle($appointment);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Appointment deleted.')]);

        return back();
    }

    /**
     * The household's members, alphabetically.
     *
     * @return array<int, array{id: int, name: string}>
     */
    private function memberOptions(Household $household): array
    {
        return $household->members()
            ->orderBy('users.name')
            ->orderBy('users.id')
            ->get(['users.id', 'users.name'])
            ->map(fn ($member) => ['id' => $member->id, 'name' => $member->name])
            ->values()
            ->all();
    }
}
