<?php

use App\Enums\UserRole;
use App\Models\Transfer;
use App\Models\User;

it('lets every member of the household view, update and delete any of its transfers, also between two others', function (string $ability) {
    $owner = User::factory()->create();
    $household = $owner->currentHousehold();
    [$partner, $child] = User::factory()->count(2)->hasAttached($household)->create(['role' => UserRole::Member]);
    $transfer = Transfer::factory()->between($partner, $owner)->create();

    expect($owner->can($ability, $transfer))->toBeTrue()
        ->and($partner->can($ability, $transfer))->toBeTrue()
        ->and($child->can($ability, $transfer))->toBeTrue();
})->with(['view', 'update', 'delete']);

it('does not let a user from another household view, update or delete the transfer', function (string $ability) {
    $transfer = Transfer::factory()->create();
    $stranger = User::factory()->create();

    expect($stranger->can($ability, $transfer))->toBeFalse();
})->with(['view', 'update', 'delete']);

it('lets a user with a household list and record transfers', function (string $ability) {
    expect(User::factory()->create()->can($ability, Transfer::class))->toBeTrue();
})->with(['viewAny', 'create']);

it('does not let a user without a household list or record transfers', function (string $ability) {
    $user = User::factory()->create();
    $user->households()->detach();

    expect($user->fresh()->can($ability, Transfer::class))->toBeFalse();
})->with(['viewAny', 'create']);

it('lets a global admin do anything with a transfer of a household they do not belong to', function (string $ability) {
    $transfer = Transfer::factory()->create();
    $admin = User::factory()->create(['role' => UserRole::Admin]);

    expect($admin->can($ability, $transfer))->toBeTrue();
})->with(['view', 'update', 'delete']);
