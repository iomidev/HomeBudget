<?php

use App\Enums\UserRole;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('the owner can delete their household and is logged out', function () {
    $owner = User::factory()->create(['role' => UserRole::Owner]);
    $household = $owner->ownedHouseholds()->sole();

    $this->actingAs($owner)
        ->delete(route('household.destroy', $household), ['password' => 'password'])
        ->assertSessionHasNoErrors()
        ->assertRedirect('/');

    $this->assertGuest();
    $this->assertModelMissing($household);
    $this->assertModelMissing($owner);
});

test('an admin can delete any household and stays logged in', function () {
    $household = User::factory()->create()->ownedHouseholds()->sole();
    $admin = User::factory()->create(['role' => UserRole::Admin]);

    $this->actingAs($admin)
        ->delete(route('household.destroy', $household), ['password' => 'password'])
        ->assertSessionHasNoErrors()
        ->assertRedirect('/');

    $this->assertAuthenticatedAs($admin);
    $this->assertModelMissing($household);
});

test('a member of the household gets 403', function () {
    $household = User::factory()->create()->ownedHouseholds()->sole();
    $member = User::factory()->hasAttached($household)->create(['role' => UserRole::Member]);

    $this->actingAs($member)
        ->delete(route('household.destroy', $household), ['password' => 'password'])
        ->assertForbidden();

    $this->assertModelExists($household);
});

test('the owner of another household gets 403', function () {
    $household = User::factory()->create()->ownedHouseholds()->sole();
    $otherOwner = User::factory()->create(['role' => UserRole::Owner]);

    $this->actingAs($otherOwner)
        ->delete(route('household.destroy', $household), ['password' => 'password'])
        ->assertForbidden();

    $this->assertModelExists($household);
});

test('the correct password is required', function () {
    $owner = User::factory()->create(['role' => UserRole::Owner]);
    $household = $owner->ownedHouseholds()->sole();

    $this->actingAs($owner)
        ->delete(route('household.destroy', $household), ['password' => 'wrong-password'])
        ->assertSessionHasErrors('password');

    $this->assertModelExists($household);
    $this->assertAuthenticatedAs($owner);
});

test('the page shows the delete section only to those who may delete the household', function (UserRole $role, bool $isOwner, bool $canDelete) {
    $household = User::factory()->create(['role' => UserRole::Owner])->ownedHouseholds()->sole();
    $user = $isOwner
        ? $household->owner
        : User::factory()->hasAttached($household)->create(['role' => $role]);

    $this->actingAs($user)
        ->get(route('household.edit'))
        ->assertInertia(fn (Assert $page) => $page->where('canDelete', $canDelete));
})->with([
    'owner' => [UserRole::Owner, true, true],
    'member' => [UserRole::Member, false, false],
    'admin who is a member' => [UserRole::Admin, false, true],
]);
