<?php

use App\Enums\UserRole;
use App\Models\Transfer;
use App\Models\User;

it('links the household, sender, receiver and the user who entered it', function () {
    $transfer = Transfer::factory()->create();

    $household = $transfer->household;

    expect($transfer->sender->currentHousehold()?->is($household))->toBeTrue()
        ->and($transfer->receiver->currentHousehold()?->is($household))->toBeTrue()
        ->and($transfer->sender->isNot($transfer->receiver))->toBeTrue()
        ->and($transfer->creator->is($transfer->sender))->toBeTrue()
        ->and($transfer->amount)->toBeGreaterThan(0);
});

it('sends money between the given members with between()', function () {
    $owner = User::factory()->create();
    $partner = User::factory()->hasAttached($owner->currentHousehold())->create(['role' => UserRole::Member]);

    $transfer = Transfer::factory()->between($partner, $owner)->create();

    expect($transfer->from_user_id)->toBe($partner->id)
        ->and($transfer->to_user_id)->toBe($owner->id)
        ->and($transfer->household_id)->toBe($owner->currentHousehold()->id)
        ->and($partner->sentTransfers()->pluck('id')->all())->toBe([$transfer->id])
        ->and($owner->receivedTransfers()->pluck('id')->all())->toBe([$transfer->id])
        ->and($owner->currentHousehold()->transfers()->pluck('id')->all())->toBe([$transfer->id]);
});

it('is limited to the given household by forHousehold()', function () {
    $own = Transfer::factory()->create();
    Transfer::factory()->create();

    expect(Transfer::forHousehold($own->household)->pluck('id')->all())->toBe([$own->id]);
});
