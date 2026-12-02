<?php

use App\Actions\User\SendSetPasswordLink;
use App\Models\User;
use App\Notifications\SetPassword;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;

it('emails the user a working link to set their password', function () {
    Notification::fake();
    $user = User::factory()->create();

    app(SendSetPasswordLink::class)->handle($user);

    Notification::assertSentTo($user, SetPassword::class, fn (SetPassword $notification) => Password::broker()->tokenExists($user, $notification->token));
});

it('fails loudly when the link cannot be sent', function () {
    Notification::fake();
    $user = User::factory()->create();
    $action = app(SendSetPasswordLink::class);
    $action->handle($user);

    expect(fn () => $action->handle($user))->toThrow(RuntimeException::class, 'Could not send the set-password link');
});
