<?php

namespace App\Actions\Household;

use App\Enums\UserRole;
use App\Models\Household;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class CreateHouseholdWithOwner
{
    /**
     * Create a user, a household they own, and their membership of it.
     *
     * @param  array{name: string, email: string, password: string}  $input
     *
     * @throws \Throwable
     */
    public function handle(array $input): User
    {
        return DB::transaction(function () use ($input): User {
            $user = new User([
                'name' => $input['name'],
                'email' => $input['email'],
                'password' => $input['password'],
            ]);
            $user->role = UserRole::Owner;
            $user->save();

            $household = new Household([
                'name' => $input['name']."'s household",
                'currency' => 'EUR',
            ]);
            $household->owner()->associate($user);
            $household->save();

            $household->members()->attach($user);

            return $user;
        });
    }
}
