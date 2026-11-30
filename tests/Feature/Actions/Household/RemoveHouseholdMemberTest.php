<?php

use App\Actions\Household\RemoveHouseholdMember;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;

it('deletes the member account, their membership, sessions and set-password link', function () {
    $owner = User::factory()->create();
    $household = $owner->ownedHouseholds()->sole();
    $member = User::factory()->hasAttached($household)->create(['role' => UserRole::Member]);
    Password::broker()->createToken($member);
    DB::table('sessions')->insert([
        'id' => 'member-session',
        'user_id' => $member->id,
        'payload' => '',
        'last_activity' => now()->timestamp,
    ]);

    app(RemoveHouseholdMember::class)->handle($household, $member);

    $this->assertModelMissing($member);
    $this->assertDatabaseMissing('household_user', ['user_id' => $member->id]);
    $this->assertDatabaseMissing('sessions', ['user_id' => $member->id]);
    $this->assertDatabaseMissing('password_reset_tokens', ['email' => $member->email]);
    expect($household->members()->pluck('users.id')->all())->toBe([$owner->id]);
});

it('refuses to remove the owner of the household', function () {
    $owner = User::factory()->create();

    expect(fn () => app(RemoveHouseholdMember::class)->handle($owner->ownedHouseholds()->sole(), $owner))
        ->toThrow(InvalidArgumentException::class, 'owner');

    $this->assertModelExists($owner);
});

it('refuses to remove a user who is not a member of the household', function () {
    $household = User::factory()->create()->ownedHouseholds()->sole();
    $stranger = User::factory()->create(['role' => UserRole::Member]);

    expect(fn () => app(RemoveHouseholdMember::class)->handle($household, $stranger))
        ->toThrow(InvalidArgumentException::class, 'not a member');

    $this->assertModelExists($stranger);
});
