<?php

namespace App\Actions\Household;

use App\Actions\Category\SeedDefaultCategories;
use App\Enums\UserRole;
use App\Models\Household;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class CreateHouseholdWithOwner
{
    public function __construct(private SeedDefaultCategories $seedDefaultCategories) {}

    /**
     * Create a user, a household they own with the default categories, and
     * their membership of it.
     *
     * @param  array{name: string, email: string, password: string, household_name?: string|null}  $input  household_name defaults to "<name>'s household"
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
                'name' => $input['household_name'] ?? $input['name']."'s household",
                'currency' => 'EUR',
            ]);
            $household->owner()->associate($user);
            $household->save();

            $household->members()->attach($user);

            $this->seedDefaultCategories->handle($household);

            return $user;
        });
    }
}
