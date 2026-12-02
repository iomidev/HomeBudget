<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Lang;

/**
 * Sent to a member the household owner just added, so they can choose a
 * password. It is a password reset link with wording for a new account.
 */
class SetPassword extends ResetPassword
{
    /**
     * Build the "set your password" mail message for the given URL.
     *
     * @param  string  $url
     */
    protected function buildMailMessage($url): MailMessage
    {
        return (new MailMessage)
            ->subject(Lang::get('Set your password'))
            ->line(Lang::get('You have been added to a household on :app.', ['app' => config('app.name')]))
            ->action(Lang::get('Set password'), $url)
            ->line(Lang::get('This link will expire in :count minutes. After that, use "Forgot password" on the login page to get a new one.', [
                'count' => config('auth.passwords.'.config('auth.defaults.passwords').'.expire'),
            ]));
    }
}
