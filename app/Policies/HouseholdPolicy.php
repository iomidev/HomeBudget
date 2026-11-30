<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Household;
use App\Models\User;

class HouseholdPolicy
{
    /**
     * Any member of the household may view it.
     */
    public function view(User $user, Household $household): bool
    {
        return $household->members()->whereKey($user->id)->exists();
    }

    /**
     * Only the household's owner may update it.
     */
    public function update(User $user, Household $household): bool
    {
        return $this->owns($user, $household);
    }

    /**
     * Only the household's owner may add or remove members.
     */
    public function manageMembers(User $user, Household $household): bool
    {
        return $this->owns($user, $household);
    }

    /**
     * Only a user with the owner role may delete the household they own.
     *
     * Global admins are allowed everything in Gate::before (AppServiceProvider).
     */
    public function delete(User $user, Household $household): bool
    {
        return $user->role === UserRole::Owner && $this->owns($user, $household);
    }

    /**
     * Determine whether the user is the household's owner (households.user_id).
     */
    private function owns(User $user, Household $household): bool
    {
        return $household->user_id === $user->id;
    }
}
