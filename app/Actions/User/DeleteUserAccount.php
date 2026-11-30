<?php

namespace App\Actions\User;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;

final class DeleteUserAccount
{
    /**
     * Delete a user's account, their transactions, and log them out
     * everywhere.
     *
     * Transactions assigned to the user (user_id) are deleted, because that
     * foreign key restricts deletion. Transactions they only entered for
     * someone else keep existing with created_by set to null.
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

            $user->transactions()->delete();

            $user->delete();
        });
    }
}
