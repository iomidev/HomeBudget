<?php

use App\Actions\Household\CreateHouseholdWithOwner;
use App\Enums\HouseholdRole;

it('creates a euro household owned by the new user', function () {
    $user = app(CreateHouseholdWithOwner::class)->handle([
        'name' => 'Anna',
        'email' => 'anna@example.com',
        'password' => 'password',
    ]);

    expect($user->role)->toBe(HouseholdRole::Owner)
        ->and($user->household->name)->toBe("Anna's household")
        ->and($user->household->currency)->toBe('EUR')
        ->and($user->household->users()->pluck('id')->all())->toBe([$user->id]);
});

it('gives each new owner a separate household', function () {
    $action = app(CreateHouseholdWithOwner::class);

    $first = $action->handle(['name' => 'Anna', 'email' => 'anna@example.com', 'password' => 'password']);
    $second = $action->handle(['name' => 'Ben', 'email' => 'ben@example.com', 'password' => 'password']);

    expect($second->household_id)->not->toBe($first->household_id);
});
