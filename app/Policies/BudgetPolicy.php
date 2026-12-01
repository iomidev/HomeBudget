<?php

namespace App\Policies;

use App\Models\Budget;
use App\Models\User;

/**
 * Every member of a household (owner or member) plans its budgets together.
 * Global admins are allowed everything in Gate::before (AppServiceProvider).
 */
class BudgetPolicy
{
    /**
     * A user with a household may see its budgets.
     */
    public function viewAny(User $user): bool
    {
        return $user->currentHousehold() !== null;
    }

    /**
     * Members of the budget's household may view it.
     */
    public function view(User $user, Budget $budget): bool
    {
        return $this->belongsToUsersHousehold($user, $budget);
    }

    /**
     * A user with a household may set budgets in it.
     */
    public function create(User $user): bool
    {
        return $user->currentHousehold() !== null;
    }

    /**
     * Members of the budget's household may change it.
     */
    public function update(User $user, Budget $budget): bool
    {
        return $this->belongsToUsersHousehold($user, $budget);
    }

    /**
     * Members of the budget's household may remove it.
     */
    public function delete(User $user, Budget $budget): bool
    {
        return $this->belongsToUsersHousehold($user, $budget);
    }

    /**
     * Determine whether the budget belongs to the user's current household.
     */
    private function belongsToUsersHousehold(User $user, Budget $budget): bool
    {
        return $user->currentHousehold()?->id === $budget->household_id;
    }
}
