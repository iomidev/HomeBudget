<?php

use App\Actions\Household\CreateHouseholdMember;
use App\Enums\UserRole;
use App\Models\User;
use App\Notifications\SetPassword;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;

it('creates a verified member of the household', function () {
    Notification::fake();
    $household = User::factory()->create()->ownedHouseholds()->sole();

    $member = app(CreateHouseholdMember::class)->handle($household, [
        'name' => 'Ben',
        'email' => 'ben@example.com',
    ]);

    expect($member->role)->toBe(UserRole::Member)
        ->and($member->email_verified_at)->not->toBeNull()
        ->and($member->currentHousehold()?->is($household))->toBeTrue()
        ->and($household->owner->isNot($member))->toBeTrue();
});

it('emails the member a working link to set their password', function () {
    Notification::fake();
    $household = User::factory()->create()->ownedHouseholds()->sole();

    $member = app(CreateHouseholdMember::class)->handle($household, [
        'name' => 'Ben',
        'email' => 'ben@example.com',
    ]);

    Notification::assertSentTo($member, SetPassword::class, function (SetPassword $notification) use ($member) {
        return Password::broker()->tokenExists($member, $notification->token);
    });
});

it('mails "Set your password" with a link to the reset password page', function () {
    $member = User::factory()->make(['email' => 'ben@example.com']);

    $mail = (new SetPassword('token-123'))->toMail($member);

    expect($mail->subject)->toBe('Set your password')
        ->and($mail->actionUrl)->toBe(route('password.reset', ['token' => 'token-123', 'email' => 'ben@example.com']));
});
