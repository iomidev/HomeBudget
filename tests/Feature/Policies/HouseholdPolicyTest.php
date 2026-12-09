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
    it('lets the owner and members of the household view it', function () {
        $owner = User::factory()->create();
        $household = $owner->ownedHouseholds()->sole();

        expect($owner->can('view', $household))->toBeTrue()
            ->and(memberOf($household)->can('view', $household))->toBeTrue();
    });

    it('does not let a user from another household view it', function () {
        $household = User::factory()->create()->ownedHouseholds()->sole();

        expect(User::factory()->create()->can('view', $household))->toBeFalse();
    });
});

describe('update and manageMembers', function () {
    it('lets the owner update the household and manage its members', function (string $ability) {
        $owner = User::factory()->create();

        expect($owner->can($ability, $owner->ownedHouseholds()->sole()))->toBeTrue();
    })->with(['update', 'manageMembers']);

    it('does not let a member who does not own the household do so', function (string $ability) {
        $household = User::factory()->create()->ownedHouseholds()->sole();

        expect(memberOf($household)->can($ability, $household))->toBeFalse();
    })->with(['update', 'manageMembers']);

    it('does not let a user from another household do so', function (string $ability) {
        $household = User::factory()->create()->ownedHouseholds()->sole();

        expect(User::factory()->create()->can($ability, $household))->toBeFalse();
    })->with(['update', 'manageMembers']);
});

describe('delete', function () {
    it('lets the owner delete the household they own', function () {
        $owner = User::factory()->create(['role' => UserRole::Owner]);

        expect($owner->can('delete', $owner->ownedHouseholds()->sole()))->toBeTrue();
    });

    it('does not let a member of the household delete it', function () {
        $household = User::factory()->create()->ownedHouseholds()->sole();

        expect(memberOf($household)->can('delete', $household))->toBeFalse();
    });

    it('does not let the owner of another household delete it', function () {
        $household = User::factory()->create()->ownedHouseholds()->sole();
        $otherOwner = User::factory()->create(['role' => UserRole::Owner]);

        expect($otherOwner->can('delete', $household))->toBeFalse();
    });

    it('does not let a user referenced as owner but whose role is member delete it', function () {
        $user = User::factory()->create(['role' => UserRole::Member]);

        expect($user->can('delete', $user->ownedHouseholds()->sole()))->toBeFalse();
    });
});

it('lets a global admin do anything with a household they do not belong to', function (string $ability) {
    $household = User::factory()->create()->ownedHouseholds()->sole();
    $admin = User::factory()->create(['role' => UserRole::Admin]);

    expect($admin->can($ability, $household))->toBeTrue();
})->with(['view', 'update', 'manageMembers', 'delete']);
