<?php

use App\Enums\UserRole;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

it('lets the owner delete their household and logs them out', function () {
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

it('lets an admin delete any household and keeps them logged in', function () {
    $household = User::factory()->create()->ownedHouseholds()->sole();
    $admin = User::factory()->create(['role' => UserRole::Admin]);

    $this->actingAs($admin)
        ->delete(route('household.destroy', $household), ['password' => 'password'])
        ->assertSessionHasNoErrors()
        ->assertRedirect('/');

    $this->assertAuthenticatedAs($admin);
    $this->assertModelMissing($household);
});

it('returns 403 for a member of the household', function () {
    $household = User::factory()->create()->ownedHouseholds()->sole();
    $member = User::factory()->hasAttached($household)->create(['role' => UserRole::Member]);

    $this->actingAs($member)
        ->delete(route('household.destroy', $household), ['password' => 'password'])
        ->assertForbidden();

    $this->assertModelExists($household);
});

it('returns 403 for the owner of another household', function () {
    $household = User::factory()->create()->ownedHouseholds()->sole();
    $otherOwner = User::factory()->create(['role' => UserRole::Owner]);

    $this->actingAs($otherOwner)
        ->delete(route('household.destroy', $household), ['password' => 'password'])
        ->assertForbidden();

    $this->assertModelExists($household);
});

it('requires the correct password', function () {
    $owner = User::factory()->create(['role' => UserRole::Owner]);
    $household = $owner->ownedHouseholds()->sole();

    $this->actingAs($owner)
        ->delete(route('household.destroy', $household), ['password' => 'wrong-password'])
        ->assertSessionHasErrors('password');

    $this->assertModelExists($household);
    $this->assertAuthenticatedAs($owner);
});

it('shows the delete section only to those who may delete the household', function (UserRole $role, bool $isOwner, bool $canDelete) {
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
