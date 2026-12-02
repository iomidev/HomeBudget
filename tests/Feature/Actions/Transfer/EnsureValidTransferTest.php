<?php

use App\Actions\Transfer\EnsureValidTransfer;
use App\Enums\UserRole;
use App\Models\User;

beforeEach(function () {
    $this->owner = User::factory()->create();
    $this->household = $this->owner->currentHousehold();
    $this->partner = User::factory()->hasAttached($this->household)->create(['role' => UserRole::Member]);
});

it('accepts a positive transfer between two different members', function () {
    app(EnsureValidTransfer::class)->handle($this->household, [
        'from_user_id' => $this->partner->id,
        'to_user_id' => $this->owner->id,
        'amount' => 1,
    ]);
})->throwsNoExceptions();

it('rejects a broken rule', function (Closure $input, string $message) {
    expect(fn () => app(EnsureValidTransfer::class)->handle($this->household, $input->call($this)))
        ->toThrow(InvalidArgumentException::class, $message);
})->with([
    'same person' => [
        fn () => ['from_user_id' => $this->owner->id, 'to_user_id' => $this->owner->id, 'amount' => 100],
        'The sender and receiver must be different members.',
    ],
    'sender from another household' => [
        fn () => ['from_user_id' => User::factory()->create()->id, 'to_user_id' => $this->owner->id, 'amount' => 100],
        'The sender and receiver must be members of the household.',
    ],
    'receiver from another household' => [
        fn () => ['from_user_id' => $this->owner->id, 'to_user_id' => User::factory()->create()->id, 'amount' => 100],
        'The sender and receiver must be members of the household.',
    ],
    'zero amount' => [
        fn () => ['from_user_id' => $this->owner->id, 'to_user_id' => $this->partner->id, 'amount' => 0],
        'The amount must be greater than 0.',
    ],
]);
