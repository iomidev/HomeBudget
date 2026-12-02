<?php

use App\Actions\Household\CreateHouseholdWithInvitedOwner;
use App\Enums\UserRole;
use App\Notifications\SetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

it('creates a household with a verified owner, its default categories, and emails a set-password link', function () {
    Notification::fake();

    $owner = app(CreateHouseholdWithInvitedOwner::class)->handle([
        'name' => 'Anna Müller',
        'email' => 'anna@example.com',
        'household_name' => 'Müller family',
    ]);

    $household = $owner->currentHousehold();

    expect($owner->role)->toBe(UserRole::Owner)
        ->and($owner->email_verified_at)->not->toBeNull()
        ->and(Hash::check('password', $owner->password))->toBeFalse()
        ->and($household->name)->toBe('Müller family')
        ->and($household->owner->is($owner))->toBeTrue()
        ->and($household->categories()->orderBy('name')->pluck('name')->all())->toBe(['Rent', 'Salary', 'Supermarket']);

    Notification::assertSentTo($owner, SetPassword::class);
});

it('names the household after the owner when no name is given', function () {
    Notification::fake();

    $owner = app(CreateHouseholdWithInvitedOwner::class)->handle([
        'name' => 'Anna Müller',
        'email' => 'anna@example.com',
        'household_name' => null,
    ]);

    expect($owner->currentHousehold()->name)->toBe("Anna Müller's household");
});
