<?php

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Insert a transfer row from $from to $to in $from's household and return its id.
 *
 * @param  array<string, mixed>  $overrides
 */
function insertTransfer(User $from, User $to, array $overrides = []): int
{
    return DB::table('transfers')->insertGetId([
        'household_id' => $from->currentHousehold()->id,
        'from_user_id' => $from->id,
        'to_user_id' => $to->id,
        'amount' => 20000,
        'date' => '2026-12-01',
        'description' => null,
        'created_by' => $from->id,
        'created_at' => now(),
        'updated_at' => now(),
        ...$overrides,
    ]);
}

/**
 * An owner and a member of the same household.
 *
 * @return array{0: User, 1: User}
 */
function ownerAndPartner(): array
{
    $owner = User::factory()->create();
    $partner = User::factory()->hasAttached($owner->currentHousehold())->create(['role' => UserRole::Member]);

    return [$owner, $partner];
}

it('stores a transfer between two members', function () {
    [$owner, $partner] = ownerAndPartner();

    $id = insertTransfer($partner, $owner, ['household_id' => $owner->currentHousehold()->id, 'description' => 'Rent share']);

    expect(DB::table('transfers')->find($id))
        ->from_user_id->toBe($partner->id)
        ->to_user_id->toBe($owner->id)
        ->amount->toBe(20000)
        ->description->toBe('Rent share');
});

it('rejects an amount that is not positive', function (int $amount) {
    [$owner, $partner] = ownerAndPartner();

    expect(fn () => insertTransfer($owner, $partner, ['amount' => $amount]))
        ->toThrow(QueryException::class, 'transfers_amount_positive');
})->with([
    'zero' => 0,
    'negative' => -100,
]);

it('prevents deleting a sender or receiver that has transfers', function (string $side) {
    [$owner, $partner] = ownerAndPartner();
    insertTransfer($owner, $partner);

    $user = $side === 'sender' ? $owner : $partner;

    expect(fn () => $user->delete())->toThrow(QueryException::class);
    $this->assertModelExists($user);
})->with(['sender', 'receiver']);

it('keeps the transfer when the user who entered it is deleted', function () {
    [$owner, $partner] = ownerAndPartner();
    $bookkeeper = User::factory()->hasAttached($owner->currentHousehold())->create(['role' => UserRole::Member]);
    $id = insertTransfer($owner, $partner, ['created_by' => $bookkeeper->id]);

    $bookkeeper->delete();

    expect(DB::table('transfers')->find($id)->created_by)->toBeNull();
});

it('is deleted together with its household', function () {
    [$owner, $partner] = ownerAndPartner();
    $id = insertTransfer($owner, $partner);

    DB::table('households')->where('id', $owner->currentHousehold()->id)->delete();

    expect(DB::table('transfers')->find($id))->toBeNull();
});
