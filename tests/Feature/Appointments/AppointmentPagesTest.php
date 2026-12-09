<?php

use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo(now()->setDate(2026, 12, 15)->setTime(12, 0));
    $this->owner = User::factory()->create(['name' => 'Anna']);
    $this->household = $this->owner->currentHousehold();
    $this->partner = User::factory()->hasAttached($this->household)->create(['name' => 'Ben', 'role' => UserRole::Member]);
});

/**
 * Valid form input for a timed appointment.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function appointmentFormInput(array $overrides = []): array
{
    return [
        'title' => 'Dentist',
        'date' => '2026-12-10',
        'all_day' => '0',
        'start_time' => '09:30',
        'end_time' => '10:15',
        'location' => 'Dr. Weber',
        'notes' => null,
        ...$overrides,
    ];
}

it('redirects guests to the login page', function (string $routeName) {
    $this->get(route($routeName))->assertRedirect(route('login'));
})->with(['appointments.index', 'appointments.create']);

describe('index', function () {
    it('lists everyone\'s appointments of the current month by default, in start order', function () {
        $later = Appointment::factory()->ownedBy($this->owner)->create(['starts_at' => '2026-12-20 14:00', 'ends_at' => null]);
        $earlier = Appointment::factory()->ownedBy($this->partner)->create([
            'title' => 'Parent-teacher meeting',
            'starts_at' => '2026-12-03 16:30',
            'ends_at' => '2026-12-03 17:00',
            'location' => 'School',
            'notes' => 'Room 12',
        ]);
        $allDay = Appointment::factory()->ownedBy($this->owner)->allDay()->create(['starts_at' => '2026-12-05']);
        Appointment::factory()->ownedBy($this->owner)->create(['starts_at' => '2026-11-30 23:00', 'ends_at' => null]);
        Appointment::factory()->ownedBy($this->owner)->create(['starts_at' => '2027-01-01 00:00', 'ends_at' => null]);

        $this->actingAs($this->owner)
            ->get(route('appointments.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('appointments/Index')
                ->where('filters', ['month' => '2026-12', 'member' => null])
                ->where('members', [['id' => $this->owner->id, 'name' => 'Anna'], ['id' => $this->partner->id, 'name' => 'Ben']])
                ->has('appointments.data', 3)
                ->where('appointments.data.0', [
                    'id' => $earlier->id,
                    'title' => 'Parent-teacher meeting',
                    'date' => '2026-12-03',
                    'all_day' => false,
                    'start_time' => '16:30',
                    'end_time' => '17:00',
                    'location' => 'School',
                    'notes' => 'Room 12',
                    'member' => 'Ben',
                    'can_update' => false,
                    'can_delete' => false,
                ])
                ->where('appointments.data.1.id', $allDay->id)
                ->where('appointments.data.1.all_day', true)
                ->where('appointments.data.1.start_time', null)
                ->where('appointments.data.1.end_time', null)
                ->where('appointments.data.2.id', $later->id)
                ->where('appointments.data.2.member', 'Anna')
                ->where('appointments.data.2.can_update', true)
                ->where('appointments.data.2.can_delete', true));
    });

    it('filters by month', function () {
        $november = Appointment::factory()->ownedBy($this->owner)->create(['starts_at' => '2026-11-30 09:00']);
        Appointment::factory()->ownedBy($this->owner)->create(['starts_at' => '2026-12-01 09:00']);

        $this->actingAs($this->owner)
            ->get(route('appointments.index', ['month' => '2026-11']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.month', '2026-11')
                ->has('appointments.data', 1)
                ->where('appointments.data.0.id', $november->id));
    });

    it('filters by member', function () {
        $partners = Appointment::factory()->ownedBy($this->partner)->create(['starts_at' => '2026-12-04 09:00']);
        Appointment::factory()->ownedBy($this->owner)->create(['starts_at' => '2026-12-05 09:00']);

        $this->actingAs($this->owner)
            ->get(route('appointments.index', ['member' => $this->partner->id]))
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.member', $this->partner->id)
                ->has('appointments.data', 1)
                ->where('appointments.data.0.id', $partners->id));
    });

    it('rejects a member from another household or a malformed month', function (string $field) {
        $input = $field === 'member'
            ? ['member' => User::factory()->create()->id]
            : ['month' => '12-2026'];

        $this->actingAs($this->owner)
            ->get(route('appointments.index', $input))
            ->assertSessionHasErrors($field);
    })->with(['member', 'month']);

    it('never lists appointments of another household', function () {
        Appointment::factory()->create(['starts_at' => '2026-12-10 09:00']);

        $this->actingAs($this->owner)
            ->get(route('appointments.index'))
            ->assertInertia(fn (Assert $page) => $page->has('appointments.data', 0));
    });

    it('runs the same number of queries however many appointments are listed', function () {
        $queriesFor = function (int $count): int {
            Appointment::query()->delete();
            Appointment::factory()->count($count)->ownedBy($this->partner)->create(['starts_at' => '2026-12-10 09:00']);
            Appointment::factory()->count($count)->ownedBy($this->owner)->create(['starts_at' => '2026-12-11 09:00']);

            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->actingAs($this->owner->fresh())->get(route('appointments.index'))->assertOk();
            DB::disableQueryLog();

            return count(DB::getQueryLog());
        };

        expect($queriesFor(5))->toBe($queriesFor(1));
    });

    it('is forbidden without a household', function () {
        $this->owner->households()->detach();

        $this->actingAs($this->owner->fresh())->get(route('appointments.index'))->assertForbidden();
    });
});

describe('create and store', function () {
    it('shows the form with today as the default date', function () {
        $this->actingAs($this->partner)
            ->get(route('appointments.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('appointments/Create')
                ->where('defaults', ['date' => '2026-12-15']));
    });

    it('adds an appointment of the acting user and shows its month', function () {
        $this->actingAs($this->partner)
            ->post(route('appointments.store'), appointmentFormInput(['date' => '2027-01-08']))
            ->assertRedirect(route('appointments.index', ['month' => '2027-01']));

        $appointment = Appointment::query()->sole();

        expect($appointment)
            ->user_id->toBe($this->partner->id)
            ->household_id->toBe($this->household->id)
            ->title->toBe('Dentist')
            ->and($appointment->starts_at->toDateTimeString())->toBe('2027-01-08 09:30:00')
            ->and($appointment->ends_at?->toDateTimeString())->toBe('2027-01-08 10:15:00');
    });

    it('adds an all-day appointment at 00:00 without an end', function () {
        $this->actingAs($this->owner)
            ->post(route('appointments.store'), appointmentFormInput(['all_day' => '1']))
            ->assertRedirect();

        expect(Appointment::query()->sole())
            ->all_day->toBeTrue()
            ->ends_at->toBeNull()
            ->starts_at->toDateTimeString()->toBe('2026-12-10 00:00:00');
    });

    it('ignores a user_id in the request', function () {
        $this->actingAs($this->owner)
            ->post(route('appointments.store'), appointmentFormInput(['user_id' => $this->partner->id]))
            ->assertRedirect();

        expect(Appointment::query()->sole()->user_id)->toBe($this->owner->id);
    });

    it('rejects an end time before the start time', function () {
        $this->actingAs($this->owner)
            ->post(route('appointments.store'), appointmentFormInput(['start_time' => '10:00', 'end_time' => '09:00']))
            ->assertSessionHasErrors('end_time');

        expect(Appointment::query()->exists())->toBeFalse();
    });

    it('is forbidden without a household', function () {
        $this->owner->households()->detach();
        $owner = $this->owner->fresh();

        $this->actingAs($owner)->get(route('appointments.create'))->assertForbidden();
        $this->actingAs($owner)->post(route('appointments.store'), appointmentFormInput())->assertForbidden();
    });
});

describe('edit and update', function () {
    it('shows the form for the user\'s own appointment', function () {
        $appointment = Appointment::factory()->ownedBy($this->partner)->create([
            'title' => 'Dentist',
            'starts_at' => '2026-12-10 09:30',
            'ends_at' => '2026-12-10 10:15',
            'location' => null,
            'notes' => 'Bring the card',
        ]);

        $this->actingAs($this->partner)
            ->get(route('appointments.edit', $appointment))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('appointments/Edit')
                ->where('appointment', [
                    'id' => $appointment->id,
                    'title' => 'Dentist',
                    'date' => '2026-12-10',
                    'all_day' => false,
                    'start_time' => '09:30',
                    'end_time' => '10:15',
                    'location' => null,
                    'notes' => 'Bring the card',
                ]));
    });

    it('updates the user\'s own appointment and keeps its user', function () {
        $appointment = Appointment::factory()->ownedBy($this->partner)->create();

        $this->actingAs($this->partner)
            ->put(route('appointments.update', $appointment), appointmentFormInput([
                'title' => 'Car service',
                'date' => '2026-11-28',
                'user_id' => $this->owner->id,
            ]))
            ->assertRedirect(route('appointments.index', ['month' => '2026-11']));

        expect($appointment->fresh())
            ->title->toBe('Car service')
            ->user_id->toBe($this->partner->id)
            ->starts_at->toDateTimeString()->toBe('2026-11-28 09:30:00');
    });

    it('rejects an end time before the start time', function () {
        $appointment = Appointment::factory()->ownedBy($this->owner)->create(['title' => 'Dentist']);

        $this->actingAs($this->owner)
            ->put(route('appointments.update', $appointment), appointmentFormInput(['title' => 'Changed', 'end_time' => '09:00']))
            ->assertSessionHasErrors('end_time');

        expect($appointment->fresh()->title)->toBe('Dentist');
    });

    it('does not let another member of the household edit the appointment', function (string $whose) {
        $appointment = Appointment::factory()->ownedBy($whose === 'owner\'s' ? $this->owner : $this->partner)->create(['title' => 'Dentist']);
        $actor = $whose === 'owner\'s' ? $this->partner : $this->owner;

        $this->actingAs($actor)->get(route('appointments.edit', $appointment))->assertForbidden();
        $this->actingAs($actor)->put(route('appointments.update', $appointment), appointmentFormInput(['title' => 'Changed']))->assertForbidden();

        expect($appointment->fresh()->title)->toBe('Dentist');
    })->with(['owner\'s', 'member\'s']);

    it('does not let a user from another household edit the appointment', function () {
        $appointment = Appointment::factory()->create(['title' => 'Dentist']);

        $this->actingAs($this->owner)->get(route('appointments.edit', $appointment))->assertForbidden();
        $this->actingAs($this->owner)->put(route('appointments.update', $appointment), appointmentFormInput(['title' => 'Changed']))->assertForbidden();

        expect($appointment->fresh()->title)->toBe('Dentist');
    });
});

describe('destroy', function () {
    it('deletes the user\'s own appointment', function () {
        $appointment = Appointment::factory()->ownedBy($this->partner)->create();

        $this->actingAs($this->partner)
            ->from(route('appointments.index'))
            ->delete(route('appointments.destroy', $appointment))
            ->assertRedirect(route('appointments.index'));

        $this->assertModelMissing($appointment);
    });

    it('does not let another member of the household delete the appointment', function () {
        $appointment = Appointment::factory()->ownedBy($this->partner)->create();

        $this->actingAs($this->owner)->delete(route('appointments.destroy', $appointment))->assertForbidden();

        $this->assertModelExists($appointment);
    });

    it('does not let a user from another household delete the appointment', function () {
        $appointment = Appointment::factory()->create();

        $this->actingAs($this->owner)->delete(route('appointments.destroy', $appointment))->assertForbidden();

        $this->assertModelExists($appointment);
    });
});
