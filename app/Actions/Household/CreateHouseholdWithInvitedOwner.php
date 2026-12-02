<?php

namespace App\Actions\Household;

use App\Actions\User\SendSetPasswordLink;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class CreateHouseholdWithInvitedOwner
{
    public function __construct(
        private CreateHouseholdWithOwner $createHouseholdWithOwner,
        private SendSetPasswordLink $sendSetPasswordLink,
    ) {}

    /**
     * Create a household with its owner for someone else (an admin does this
     * now that public registration is off). The owner gets a random password
     * nobody sees, a verified email, and a link to choose their own password.
     *
     * @param  array{name: string, email: string, household_name: string|null}  $input
     *
     * @throws \Throwable
     */
    public function handle(array $input): User
    {
        $owner = DB::transaction(function () use ($input): User {
            $owner = $this->createHouseholdWithOwner->handle([
                'name' => $input['name'],
                'email' => $input['email'],
                'password' => Str::password(32),
                'household_name' => $input['household_name'],
            ]);

            $owner->email_verified_at = now();
            $owner->save();

            return $owner;
        });

        $this->sendSetPasswordLink->handle($owner);

        return $owner;
    }
}
