<?php

use App\Models\Household;
use App\Models\User;
use App\Notifications\SetPassword;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    Notification::fake();
});

it('creates a household and its owner from the arguments', function () {
    $this->artisan('household:create', [
        'name' => 'Anna Müller',
        'email' => 'Anna@Example.com',
        '--household' => 'Müller family',
    ])
        ->expectsOutputToContain('Created "Müller family" with owner Anna Müller <anna@example.com>.')
        ->assertSuccessful();

    $owner = User::firstWhere('email', 'anna@example.com');

    expect($owner->currentHousehold()->name)->toBe('Müller family');
    Notification::assertSentTo($owner, SetPassword::class);
});

it('asks for the name and email when they are missing', function () {
    $this->artisan('household:create')
        ->expectsQuestion('What is the owner\'s full name?', 'Ben Weber')
        ->expectsQuestion('What is the owner\'s email address?', 'ben@example.com')
        ->assertSuccessful();

    expect(User::firstWhere('email', 'ben@example.com')->currentHousehold()->name)->toBe("Ben Weber's household");
});

it('refuses an email that already belongs to a user, and creates nothing', function () {
    $existing = User::factory()->create(['email' => 'anna@example.com']);

    $this->artisan('household:create', ['name' => 'Anna Müller', 'email' => 'anna@example.com'])
        ->expectsOutputToContain('The email has already been taken.')
        ->assertFailed();

    expect(Household::count())->toBe(1)
        ->and($existing->fresh()->currentHousehold()?->owner?->is($existing))->toBeTrue();
    Notification::assertNothingSent();
});

it('refuses an invalid email', function () {
    $this->artisan('household:create', ['name' => 'Anna Müller', 'email' => 'not-an-email'])
        ->expectsOutputToContain('The email field must be a valid email address.')
        ->assertFailed();

    expect(User::count())->toBe(0);
});
