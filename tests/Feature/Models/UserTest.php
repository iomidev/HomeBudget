<?php

use App\Models\Household;
use App\Models\User;

it('returns the household the user is a member of as the current household', function () {
    $household = Household::factory()->create();
    $member = User::factory()->hasAttached($household)->create();

    expect($member->currentHousehold()?->is($household))->toBeTrue();
});

it('returns no current household for a user without a membership', function () {
    $user = User::factory()->create();
    $user->households()->detach();

    expect($user->fresh()->currentHousehold())->toBeNull();
});
