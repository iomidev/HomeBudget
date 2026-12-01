<?php

use App\Actions\Transfer\UpdateTransfer;
use App\Enums\UserRole;
use App\Models\Transfer;
use App\Models\User;

it('changes the transfer and keeps who entered it', function () {
    $owner = User::factory()->create();
    $partner = User::factory()->hasAttached($owner->currentHousehold())->create(['role' => UserRole::Member]);
    $transfer = Transfer::factory()->between($partner, $owner)->create(['amount' => 20000]);

    app(UpdateTransfer::class)->handle($transfer, [
        'from_user_id' => $owner->id,
        'to_user_id' => $partner->id,
        'amount' => 5000,
        'date' => '2026-11-30',
        'description' => 'Paid back',
    ]);

    $transfer->refresh();

    expect($transfer->from_user_id)->toBe($owner->id)
        ->and($transfer->to_user_id)->toBe($partner->id)
        ->and($transfer->amount)->toBe(5000)
        ->and($transfer->date->toDateString())->toBe('2026-11-30')
        ->and($transfer->description)->toBe('Paid back')
        ->and($transfer->created_by)->toBe($partner->id);
});

it('leaves the transfer unchanged when the update breaks a rule', function () {
    $transfer = Transfer::factory()->create(['amount' => 20000]);

    expect(fn () => app(UpdateTransfer::class)->handle($transfer, [
        'from_user_id' => $transfer->from_user_id,
        'to_user_id' => User::factory()->create()->id,
        'amount' => 5000,
        'date' => '2026-11-30',
        'description' => null,
    ]))->toThrow(InvalidArgumentException::class);

    expect($transfer->fresh()->amount)->toBe(20000);
});
