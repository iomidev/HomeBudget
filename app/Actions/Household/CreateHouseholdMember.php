<?php

namespace App\Actions\Household;

use App\Actions\User\SendSetPasswordLink;
use App\Enums\UserRole;
use App\Models\Household;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class CreateHouseholdMember
{
    public function __construct(private SendSetPasswordLink $sendSetPasswordLink) {}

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

        $this->sendSetPasswordLink->handle($member);

        return $member;
    }
}
