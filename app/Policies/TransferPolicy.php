<?php

namespace App\Policies;

use App\Models\Transfer;
use App\Models\User;

/**
 * Every member of a household (owner or member) manages all of its
 * transfers, including ones between two other members. Global admins are
 * allowed everything in Gate::before (AppServiceProvider).
 */
class TransferPolicy
{
    /**
     * A user with a household may list its transfers.
     */
    public function viewAny(User $user): bool
    {
        return $user->currentHousehold() !== null;
    }

    /**
     * Members of the transfer's household may view it.
     */
    public function view(User $user, Transfer $transfer): bool
    {
        return $this->belongsToUsersHousehold($user, $transfer);
    }

    /**
     * A user with a household may record transfers in it.
     */
    public function create(User $user): bool
    {
        return $user->currentHousehold() !== null;
    }

    /**
     * Members of the transfer's household may update it.
     */
    public function update(User $user, Transfer $transfer): bool
    {
        return $this->belongsToUsersHousehold($user, $transfer);
    }

    /**
     * Members of the transfer's household may delete it.
     */
    public function delete(User $user, Transfer $transfer): bool
    {
        return $this->belongsToUsersHousehold($user, $transfer);
    }

    /**
     * Determine whether the transfer belongs to the user's current household.
     */
    private function belongsToUsersHousehold(User $user, Transfer $transfer): bool
    {
        return $user->currentHousehold()?->id === $transfer->household_id;
    }
}
