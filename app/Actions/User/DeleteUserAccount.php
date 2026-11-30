<?php

namespace App\Actions\User;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;

final class DeleteUserAccount
{
    /**
     * Delete a user's account and log them out everywhere.
     *
     * Memberships and passkeys go with the user (FK cascade). Sessions have
     * no foreign key and password reset tokens are keyed by email, so both
     * are removed here; otherwise the user would stay logged in, or an old
     * set-password link would linger.
     *
     * @throws \Throwable
     */
    public function handle(User $user): void
    {
        DB::transaction(function () use ($user): void {
            Password::broker()->deleteToken($user);

            DB::table('sessions')->where('user_id', $user->id)->delete();

            $user->delete();
        });
    }
}
