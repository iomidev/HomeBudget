<?php

use App\Enums\UserRole;
use App\Models\Transaction;
use App\Models\User;

it('lets the owner and members of the household view, update and delete any of its transactions', function (UserRole $role, string $ability) {
    $owner = User::factory()->create();
    $member = User::factory()->hasAttached($owner->currentHousehold())->create(['role' => UserRole::Member]);
    $user = $role === UserRole::Owner ? $owner : $member;
    $otherPerson = $role === UserRole::Owner ? $member : $owner;
    $transaction = Transaction::factory()->for($otherPerson)->create();

    expect($user->can($ability, $transaction))->toBeTrue();
})->with([
    'owner' => UserRole::Owner,
    'member' => UserRole::Member,
])->with(['view', 'update', 'delete']);

it('does not let a user from another household view, update or delete the transaction', function (string $ability) {
    $transaction = Transaction::factory()->create();
    $stranger = User::factory()->create();

    expect($stranger->can($ability, $transaction))->toBeFalse();
})->with(['view', 'update', 'delete']);

it('lets a user with a household list and record transactions', function (string $ability) {
    expect(User::factory()->create()->can($ability, Transaction::class))->toBeTrue();
})->with(['viewAny', 'create']);

it('does not let a user without a household list or record transactions', function (string $ability) {
    $user = User::factory()->create();
    $user->households()->detach();

    expect($user->fresh()->can($ability, Transaction::class))->toBeFalse();
})->with(['viewAny', 'create']);

it('lets a global admin do anything with a transaction of a household they do not belong to', function (string $ability) {
    $transaction = Transaction::factory()->create();
    $admin = User::factory()->create(['role' => UserRole::Admin]);

    expect($admin->can($ability, $transaction))->toBeTrue();
})->with(['view', 'update', 'delete']);

it('does not let members delete a flagged transaction, but lets them update it', function () {
    $user = User::factory()->create();
    $transaction = Transaction::factory()->for($user)->create(['flagged_at' => now()]);

    expect($user->can('delete', $transaction))->toBeFalse()
        ->and($user->can('update', $transaction))->toBeTrue();
});

it('lets a global admin delete a flagged transaction', function () {
    $transaction = Transaction::factory()->create(['flagged_at' => now()]);
    $admin = User::factory()->create(['role' => UserRole::Admin]);

    expect($admin->can('delete', $transaction))->toBeTrue();
});
