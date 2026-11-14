<?php

namespace App\Actions\Household;

use App\Enums\HouseholdRole;
use App\Models\Household;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class CreateHouseholdWithOwner
{
    /**
     * Create a household and a user who owns it.
     *
     * @param  array{name: string, email: string, password: string}  $input
     *
     * @throws \Throwable
     */
    public function handle(array $input): User
    {
        return DB::transaction(function () use ($input): User {
            $household = Household::create([
                'name' => $input['name']."'s household",
                'currency' => 'EUR',
            ]);

            $user = new User([
                'name' => $input['name'],
                'email' => $input['email'],
                'password' => $input['password'],
            ]);
            $user->role = HouseholdRole::Owner;
            $user->household()->associate($household);
            $user->save();

            return $user;
        });
    }
}
