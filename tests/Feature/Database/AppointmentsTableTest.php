<?php

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Insert an appointment row for $user in the user's household and return its id.
 *
 * @param  array<string, mixed>  $overrides
 */
function insertAppointment(User $user, array $overrides = []): int
{
    return DB::table('appointments')->insertGetId([
        'household_id' => $user->currentHousehold()->id,
        'user_id' => $user->id,
        'title' => 'Dentist',
        'starts_at' => '2026-12-10 09:00:00',
        'ends_at' => '2026-12-10 10:00:00',
        'location' => null,
        'notes' => null,
        'created_at' => now(),
        'updated_at' => now(),
        ...$overrides,
    ]);
}

it('stores an appointment of a member', function () {
    $user = User::factory()->create();

    $id = insertAppointment($user, ['location' => 'Dr. Weber', 'notes' => 'Bring the insurance card']);

    expect(DB::table('appointments')->find($id))
        ->user_id->toBe($user->id)
        ->title->toBe('Dentist')
        ->starts_at->toBe('2026-12-10 09:00:00')
        ->ends_at->toBe('2026-12-10 10:00:00')
        ->location->toBe('Dr. Weber')
        ->notes->toBe('Bring the insurance card');
});

it('is not all day by default', function () {
    $id = insertAppointment(User::factory()->create());

    expect(DB::table('appointments')->find($id)->all_day)->toBe(0);
});

it('accepts an appointment without an end or ending when it starts', function (?string $endsAt) {
    $id = insertAppointment(User::factory()->create(), ['ends_at' => $endsAt]);

    expect(DB::table('appointments')->find($id)->ends_at)->toBe($endsAt);
})->with([
    'no end' => null,
    'same time' => '2026-12-10 09:00:00',
]);

it('rejects an end before the start', function () {
    $user = User::factory()->create();

    expect(fn () => insertAppointment($user, ['ends_at' => '2026-12-10 08:59:59']))
        ->toThrow(QueryException::class, 'appointments_ends_after_start');
});

it('is deleted together with its user', function () {
    $user = User::factory()->create();
    $id = insertAppointment($user);

    $user->delete();

    expect(DB::table('appointments')->find($id))->toBeNull();
});

it('is deleted together with its household', function () {
    $user = User::factory()->create();
    $id = insertAppointment($user);

    DB::table('households')->where('id', $user->currentHousehold()->id)->delete();

    expect(DB::table('appointments')->find($id))->toBeNull();
});

it('indexes appointments by household and by user, ordered by start', function () {
    $columns = collect(Schema::getIndexes('appointments'))->pluck('columns');

    expect($columns)
        ->toContain(['household_id', 'starts_at'])
        ->toContain(['user_id', 'starts_at']);
});
