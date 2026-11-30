<?php

namespace App\Actions\Household;

use App\Enums\UserRole;
use App\Models\Household;
use App\Models\User;
use App\Notifications\SetPassword;
use Illuminate\Contracts\Auth\PasswordBroker;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use RuntimeException;

final class CreateHouseholdMember
{
    /**
     * Create a verified member of the household and email them a link to
     * set their password. The random password is never shown to anyone.
     *
     * @param  array{name: string, email: string}  $input
     *
     * @throws \Throwable
     */
    public function handle(Household $household, array $input): User
    {
        $member = DB::transaction(function () use ($household, $input): User {
            $member = new User([
                'name' => $input['name'],
                'email' => $input['email'],
                'password' => Str::password(32),
            ]);
            $member->role = UserRole::Member;
            $member->email_verified_at = now();
            $member->save();

            $household->members()->attach($member);

            return $member;
        });

        $status = Password::broker()->sendResetLink(
            ['email' => $member->email],
            fn (User $user, string $token) => $user->notify(new SetPassword($token)),
        );

        if ($status !== PasswordBroker::RESET_LINK_SENT) {
            throw new RuntimeException("Could not send the set-password link: {$status}");
        }

        return $member;
    }
}
