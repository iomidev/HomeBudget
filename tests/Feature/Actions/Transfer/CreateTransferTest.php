<?php

use App\Actions\Transfer\CreateTransfer;
use App\Enums\UserRole;
use App\Models\User;

it('records a transfer between two members, entered by the acting user', function () {
    $owner = User::factory()->create();
    $household = $owner->currentHousehold();
    [$partner, $child] = User::factory()->count(2)->hasAttached($household)->create(['role' => UserRole::Member]);

    $transfer = app(CreateTransfer::class)->handle($household, $child, [
        'from_user_id' => $partner->id,
        'to_user_id' => $owner->id,
        'amount' => 20000,
        'date' => '2026-12-01',
        'description' => 'Rent share',
    ]);

    expect($transfer->household_id)->toBe($household->id)
        ->and($transfer->from_user_id)->toBe($partner->id)
        ->and($transfer->to_user_id)->toBe($owner->id)
        ->and($transfer->created_by)->toBe($child->id)
        ->and($transfer->amount)->toBe(20000)
        ->and($transfer->date->toDateString())->toBe('2026-12-01')
        ->and($transfer->description)->toBe('Rent share');
});

it('stores nothing when the transfer breaks a rule', function () {
    $owner = User::factory()->create();
    $household = $owner->currentHousehold();

    expect(fn () => app(CreateTransfer::class)->handle($household, $owner, [
        'from_user_id' => $owner->id,
        'to_user_id' => $owner->id,
        'amount' => 20000,
        'date' => '2026-12-01',
        'description' => null,
    ]))->toThrow(InvalidArgumentException::class);

    expect($household->transfers()->count())->toBe(0);
});
