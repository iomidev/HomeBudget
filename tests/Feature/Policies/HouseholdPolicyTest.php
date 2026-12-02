<?php

use App\Enums\UserRole;
use App\Models\Household;
use App\Models\User;

/**
 * Create a user with the given role who is a member, not the owner, of the household.
 */
function memberOf(Household $household, UserRole $role = UserRole::Member): User
{
    return User::factory()
        ->hasAttached($household)
        ->create(['role' => $role]);
}

describe('view', function () {
    test('the owner and members of the household may view it', function () {
        $owner = User::factory()->create();
        $household = $owner->ownedHouseholds()->sole();

        expect($owner->can('view', $household))->toBeTrue()
            ->and(memberOf($household)->can('view', $household))->toBeTrue();
    });

    test('a user from another household may not view it', function () {
        $household = User::factory()->create()->ownedHouseholds()->sole();

        expect(User::factory()->create()->can('view', $household))->toBeFalse();
    });
});

describe('update and manageMembers', function () {
    test('the owner may update the household and manage its members', function (string $ability) {
        $owner = User::factory()->create();

        expect($owner->can($ability, $owner->ownedHouseholds()->sole()))->toBeTrue();
    })->with(['update', 'manageMembers']);

    test('a member who does not own the household may not', function (string $ability) {
        $household = User::factory()->create()->ownedHouseholds()->sole();

        expect(memberOf($household)->can($ability, $household))->toBeFalse();
    })->with(['update', 'manageMembers']);

    test('a user from another household may not', function (string $ability) {
        $household = User::factory()->create()->ownedHouseholds()->sole();

        expect(User::factory()->create()->can($ability, $household))->toBeFalse();
    })->with(['update', 'manageMembers']);
});

describe('delete', function () {
    test('the owner may delete the household they own', function () {
        $owner = User::factory()->create(['role' => UserRole::Owner]);

        expect($owner->can('delete', $owner->ownedHouseholds()->sole()))->toBeTrue();
    });

    test('a member of the household may not delete it', function () {
        $household = User::factory()->create()->ownedHouseholds()->sole();

        expect(memberOf($household)->can('delete', $household))->toBeFalse();
    });

    test('the owner of another household may not delete it', function () {
        $household = User::factory()->create()->ownedHouseholds()->sole();
        $otherOwner = User::factory()->create(['role' => UserRole::Owner]);

        expect($otherOwner->can('delete', $household))->toBeFalse();
    });

    test('a user referenced as owner but whose role is member may not delete it', function () {
        $user = User::factory()->create(['role' => UserRole::Member]);

        expect($user->can('delete', $user->ownedHouseholds()->sole()))->toBeFalse();
    });
});

test('a global admin may do anything with a household they do not belong to', function (string $ability) {
    $household = User::factory()->create()->ownedHouseholds()->sole();
    $admin = User::factory()->create(['role' => UserRole::Admin]);

    expect($admin->can($ability, $household))->toBeTrue();
})->with(['view', 'update', 'manageMembers', 'delete']);
