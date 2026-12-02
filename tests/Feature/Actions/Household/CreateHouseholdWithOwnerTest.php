<?php

use App\Actions\Household\CreateHouseholdWithOwner;
use App\Enums\UserRole;

it('creates a euro household owned by the new user, who is its only member', function () {
    $user = app(CreateHouseholdWithOwner::class)->handle([
        'name' => 'Anna',
        'email' => 'anna@example.com',
        'password' => 'password',
    ]);

    $household = $user->households()->sole();

    expect($user->role)->toBe(UserRole::Owner)
        ->and($household->name)->toBe("Anna's household")
        ->and($household->currency)->toBe('EUR')
        ->and($household->owner->is($user))->toBeTrue()
        ->and($household->members()->pluck('users.id')->all())->toBe([$user->id]);
});

it('gives each new owner a separate household', function () {
    $action = app(CreateHouseholdWithOwner::class);

    $first = $action->handle(['name' => 'Anna', 'email' => 'anna@example.com', 'password' => 'password']);
    $second = $action->handle(['name' => 'Ben', 'email' => 'ben@example.com', 'password' => 'password']);

    expect($second->households()->sole()->id)->not->toBe($first->households()->sole()->id);
});

it('seeds the default categories for the new household', function () {
    $user = app(CreateHouseholdWithOwner::class)->handle([
        'name' => 'Anna',
        'email' => 'anna@example.com',
        'password' => 'password',
    ]);

    expect($user->currentHousehold()->categories()->orderBy('name')->pluck('name')->all())
        ->toBe(['Rent', 'Salary', 'Supermarket']);
});
