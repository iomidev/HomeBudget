<?php

use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\User;

it('lets the appointment\'s own user view, update and delete it', function (string $role, string $ability) {
    $owner = User::factory()->create();
    $user = $role === 'owner'
        ? $owner
        : User::factory()->hasAttached($owner->currentHousehold())->create(['role' => UserRole::Member]);
    $appointment = Appointment::factory()->ownedBy($user)->create();

    expect($user->can($ability, $appointment))->toBeTrue();
})->with(['owner', 'member'])->with(['view', 'update', 'delete']);

it('lets another member of the household view the appointment', function () {
    $owner = User::factory()->create();
    $partner = User::factory()->hasAttached($owner->currentHousehold())->create(['role' => UserRole::Member]);

    expect($partner->can('view', Appointment::factory()->ownedBy($owner)->create()))->toBeTrue()
        ->and($owner->can('view', Appointment::factory()->ownedBy($partner)->create()))->toBeTrue();
});

it('does not let another member of the household update or delete the appointment, not even the owner', function (string $ability) {
    $owner = User::factory()->create();
    $partner = User::factory()->hasAttached($owner->currentHousehold())->create(['role' => UserRole::Member]);

    expect($partner->can($ability, Appointment::factory()->ownedBy($owner)->create()))->toBeFalse()
        ->and($owner->can($ability, Appointment::factory()->ownedBy($partner)->create()))->toBeFalse();
})->with(['update', 'delete']);

it('does not let a user from another household view, update or delete the appointment', function (string $ability) {
    $appointment = Appointment::factory()->create();
    $stranger = User::factory()->create();

    expect($stranger->can($ability, $appointment))->toBeFalse();
})->with(['view', 'update', 'delete']);

it('does not let a user change their own appointment once it is in another household', function (string $ability) {
    $user = User::factory()->create();
    $appointment = Appointment::factory()->ownedBy($user)->create();
    $appointment->household_id = User::factory()->create()->currentHousehold()->id;

    expect($user->can($ability, $appointment))->toBeFalse();
})->with(['view', 'update', 'delete']);

it('lets a user with a household list and add appointments', function (string $ability) {
    expect(User::factory()->create()->can($ability, Appointment::class))->toBeTrue();
})->with(['viewAny', 'create']);

it('does not let a user without a household list or add appointments', function (string $ability) {
    $user = User::factory()->create();
    $user->households()->detach();

    expect($user->fresh()->can($ability, Appointment::class))->toBeFalse();
})->with(['viewAny', 'create']);

it('lets a global admin do anything with an appointment of another user in a household they do not belong to', function (string $ability) {
    $appointment = Appointment::factory()->create();
    $admin = User::factory()->create(['role' => UserRole::Admin]);

    expect($admin->can($ability, $appointment))->toBeTrue();
})->with(['view', 'update', 'delete']);
