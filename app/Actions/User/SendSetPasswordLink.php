<?php

namespace App\Actions\User;

use App\Models\User;
use App\Notifications\SetPassword;
use Illuminate\Contracts\Auth\PasswordBroker;
use Illuminate\Support\Facades\Password;
use RuntimeException;

final class SendSetPasswordLink
{
    /**
     * Email a user whose account someone else created a link to choose their
     * own password (a password reset link worded for a new account).
     *
     * @throws RuntimeException when the link could not be sent
     */
    public function handle(User $user): void
    {
        $status = Password::broker()->sendResetLink(
            ['email' => $user->email],
            fn (User $recipient, string $token) => $recipient->notify(new SetPassword($token)),
        );

        if ($status !== PasswordBroker::RESET_LINK_SENT) {
            throw new RuntimeException("Could not send the set-password link: {$status}");
        }
    }
}
