<?php

use App\Enums\UserRole;
use App\Models\Transaction;
use App\Models\Transfer;
use App\Models\User;
use App\Notifications\SetPassword;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

test('the owner can add a member, who gets a set-password email', function () {
    Notification::fake();
    $owner = User::factory()->create();
    $household = $owner->ownedHouseholds()->sole();

    $this->actingAs($owner)
        ->post(route('household.members.store'), ['name' => 'Ben', 'email' => 'ben@example.com'])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('household.edit'));

    $member = User::firstWhere('email', 'ben@example.com');

    expect($member->currentHousehold()?->is($household))->toBeTrue();
    Notification::assertSentTo($member, SetPassword::class);
});

test('a member who does not own the household gets 403', function () {
    Notification::fake();
    $household = User::factory()->create()->ownedHouseholds()->sole();
    $member = User::factory()->hasAttached($household)->create(['role' => UserRole::Member]);

    $this->actingAs($member)
        ->post(route('household.members.store'), ['name' => 'Ben', 'email' => 'ben@example.com'])
        ->assertForbidden();

    $this->assertDatabaseMissing('users', ['email' => 'ben@example.com']);
    Notification::assertNothingSent();
});

test('a user without a household gets 403', function () {
    $user = User::factory()->create(['role' => UserRole::Admin]);
    $user->households()->detach();

    $this->actingAs($user)
        ->post(route('household.members.store'), ['name' => 'Ben', 'email' => 'ben@example.com'])
        ->assertForbidden();
});

test('a user of another household cannot be added', function () {
    Notification::fake();
    $owner = User::factory()->create();
    $stranger = User::factory()->create();
    $strangersHousehold = $stranger->currentHousehold();

    $this->actingAs($owner)
        ->post(route('household.members.store'), ['name' => 'Taken', 'email' => $stranger->email])
        ->assertSessionHasErrors('email');

    expect($stranger->fresh()->currentHousehold()?->is($strangersHousehold))->toBeTrue();
    Notification::assertNothingSent();
});

test('the member details are validated', function (array $input, string $field) {
    $owner = User::factory()->create();

    $this->actingAs($owner)
        ->post(route('household.members.store'), $input)
        ->assertSessionHasErrors($field);
})->with([
    'missing name' => [['name' => '', 'email' => 'ben@example.com'], 'name'],
    'missing email' => [['name' => 'Ben', 'email' => ''], 'email'],
    'invalid email' => [['name' => 'Ben', 'email' => 'not-an-email'], 'email'],
]);

test('the page shows the add-member form only to those who may manage members', function (UserRole $role, bool $isOwner, bool $canManageMembers) {
    $household = User::factory()->create()->ownedHouseholds()->sole();
    $user = $isOwner
        ? $household->owner
        : User::factory()->hasAttached($household)->create(['role' => $role]);

    $this->actingAs($user)
        ->get(route('household.edit'))
        ->assertInertia(fn (Assert $page) => $page->where('canManageMembers', $canManageMembers));
})->with([
    'owner' => [UserRole::Owner, true, true],
    'member' => [UserRole::Member, false, false],
    'admin who is a member' => [UserRole::Admin, false, true],
]);

describe('remove', function () {
    test('the owner can remove a member, whose account is deleted', function () {
        $owner = User::factory()->create();
        $member = User::factory()->hasAttached($owner->ownedHouseholds()->sole())->create(['role' => UserRole::Member]);

        $this->actingAs($owner)
            ->delete(route('household.members.destroy', $member))
            ->assertRedirect(route('household.edit'));

        $this->assertModelMissing($member);
    });

    test('removing a member deletes their transfers and transactions, and keeps everyone else\'s', function () {
        $owner = User::factory()->create();
        $household = $owner->currentHousehold();
        [$member, $child] = User::factory()->count(2)->hasAttached($household)->create(['role' => UserRole::Member]);
        $sent = Transfer::factory()->between($member, $owner)->create();
        $received = Transfer::factory()->between($owner, $member)->create();
        $betweenOthers = Transfer::factory()->between($owner, $child)->create(['created_by' => $member->id]);
        $membersTransaction = Transaction::factory()->for($member)->create();
        $ownersTransaction = Transaction::factory()->for($owner)->create();

        $this->actingAs($owner)
            ->delete(route('household.members.destroy', $member))
            ->assertRedirect(route('household.edit'));

        $this->assertModelMissing($member);
        $this->assertModelMissing($sent);
        $this->assertModelMissing($received);
        $this->assertModelMissing($membersTransaction);
        $this->assertModelExists($betweenOthers);
        $this->assertModelExists($ownersTransaction);
        expect($betweenOthers->fresh()->created_by)->toBeNull();
    });

    test('an admin who is a member can remove another member', function () {
        $household = User::factory()->create()->ownedHouseholds()->sole();
        $admin = User::factory()->hasAttached($household)->create(['role' => UserRole::Admin]);
        $member = User::factory()->hasAttached($household)->create(['role' => UserRole::Member]);

        $this->actingAs($admin)
            ->delete(route('household.members.destroy', $member))
            ->assertRedirect(route('household.edit'));

        $this->assertModelMissing($member);
    });

    test('a member who does not own the household gets 403', function () {
        $household = User::factory()->create()->ownedHouseholds()->sole();
        $member = User::factory()->hasAttached($household)->create(['role' => UserRole::Member]);
        $otherMember = User::factory()->hasAttached($household)->create(['role' => UserRole::Member]);

        $this->actingAs($member)
            ->delete(route('household.members.destroy', $otherMember))
            ->assertForbidden();

        $this->assertModelExists($otherMember);
    });

    test('the owner cannot remove themselves', function () {
        $owner = User::factory()->create();

        $this->actingAs($owner)
            ->delete(route('household.members.destroy', $owner))
            ->assertForbidden();

        $this->assertModelExists($owner);
    });

    test('an admin cannot remove the owner either', function () {
        $owner = User::factory()->create();
        $admin = User::factory()->hasAttached($owner->ownedHouseholds()->sole())->create(['role' => UserRole::Admin]);

        $this->actingAs($admin)
            ->delete(route('household.members.destroy', $owner))
            ->assertForbidden();

        $this->assertModelExists($owner);
    });

    test('a user from another household gets 404 and is not deleted', function () {
        $owner = User::factory()->create();
        $stranger = User::factory()->create();

        $this->actingAs($owner)
            ->delete(route('household.members.destroy', $stranger))
            ->assertNotFound();

        $this->assertModelExists($stranger);
    });

    test('a user without a household gets 403', function () {
        $user = User::factory()->create(['role' => UserRole::Admin]);
        $user->households()->detach();
        $someone = User::factory()->create();

        $this->actingAs($user)
            ->delete(route('household.members.destroy', $someone))
            ->assertForbidden();

        $this->assertModelExists($someone);
    });
});
