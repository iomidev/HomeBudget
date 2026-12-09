<?php

use App\Enums\UserRole;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

it('redirects guests to the login page', function () {
    $this->get(route('household.edit'))->assertRedirect(route('login'));
});

it('shows the household and its members, owner included, on the household page', function () {
    $owner = User::factory()->create(['name' => 'Anna']);
    $household = $owner->ownedHouseholds()->sole();
    $partner = User::factory()->hasAttached($household)->create(['name' => 'Ben', 'role' => UserRole::Member]);

    $this->actingAs($partner)
        ->get(route('household.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('settings/Household')
            ->where('household', [
                'id' => $household->id,
                'user_id' => $owner->id,
                'name' => $household->name,
                'currency' => 'EUR',
            ])
            ->where('members', [
                ['id' => $owner->id, 'name' => 'Anna', 'email' => $owner->email, 'role' => 'owner'],
                ['id' => $partner->id, 'name' => 'Ben', 'email' => $partner->email, 'role' => 'member'],
            ]));
});

it('does not list members of other households', function () {
    $user = User::factory()->create();
    $stranger = User::factory()->create();

    $this->actingAs($user)
        ->get(route('household.edit'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('members', 1)
            ->where('members.0.id', $user->id)
            ->whereNot('household.id', $stranger->currentHousehold()->id));
});

it('returns 404 for a user without a household', function () {
    $user = User::factory()->create(['role' => UserRole::Admin]);
    $user->households()->detach();

    $this->actingAs($user)->get(route('household.edit'))->assertNotFound();
});

it('shows the rename form only to those who may rename the household', function (UserRole $role, bool $isOwner, bool $canUpdate) {
    $household = User::factory()->create()->ownedHouseholds()->sole();
    $user = $isOwner
        ? $household->owner
        : User::factory()->hasAttached($household)->create(['role' => $role]);

    $this->actingAs($user)
        ->get(route('household.edit'))
        ->assertInertia(fn (Assert $page) => $page->where('canUpdate', $canUpdate));
})->with([
    'owner' => [UserRole::Owner, true, true],
    'member' => [UserRole::Member, false, false],
    'admin who is a member' => [UserRole::Admin, false, true],
]);

describe('rename', function () {
    it('lets the owner rename the household', function () {
        $owner = User::factory()->create();
        $household = $owner->ownedHouseholds()->sole();

        $this->actingAs($owner)
            ->patch(route('household.update'), ['name' => 'Müller family'])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('household.edit'));

        expect($household->fresh()->name)->toBe('Müller family');
    });

    it('returns 403 for a member who does not own the household', function () {
        $household = User::factory()->create()->ownedHouseholds()->sole();
        $member = User::factory()->hasAttached($household)->create(['role' => UserRole::Member]);

        $this->actingAs($member)
            ->patch(route('household.update'), ['name' => 'Taken over'])
            ->assertForbidden();

        expect($household->fresh()->name)->not->toBe('Taken over');
    });

    it('returns 403 for a user without a household', function () {
        $user = User::factory()->create(['role' => UserRole::Admin]);
        $user->households()->detach();

        $this->actingAs($user)
            ->patch(route('household.update'), ['name' => 'Nowhere'])
            ->assertForbidden();
    });

    it('leaves other households untouched when renaming', function () {
        $owner = User::factory()->create();
        $otherHousehold = User::factory()->create()->ownedHouseholds()->sole();

        $this->actingAs($owner)->patch(route('household.update'), ['name' => 'Müller family']);

        expect($otherHousehold->fresh()->name)->not->toBe('Müller family');
    });

    it('validates the name', function (mixed $name) {
        $owner = User::factory()->create();

        $this->actingAs($owner)
            ->patch(route('household.update'), ['name' => $name])
            ->assertSessionHasErrors('name');
    })->with([
        'missing' => [''],
        'too long' => [str_repeat('a', 256)],
        'not a string' => [['array']],
    ]);
});
