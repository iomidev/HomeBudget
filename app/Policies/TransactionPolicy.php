<?php

namespace App\Policies;

use App\Models\Transaction;
use App\Models\User;

/**
 * Every member of a household (owner or member) manages all of its
 * transactions together, including ones assigned to another member. Global
 * admins are allowed everything in Gate::before (AppServiceProvider).
 */
class TransactionPolicy
{
    /**
     * A user with a household may list its transactions.
     */
    public function viewAny(User $user): bool
    {
        return $user->currentHousehold() !== null;
    }

    /**
     * Members of the transaction's household may view it.
     */
    public function view(User $user, Transaction $transaction): bool
    {
        return $this->belongsToUsersHousehold($user, $transaction);
    }

    /**
     * A user with a household may record transactions in it.
     */
    public function create(User $user): bool
    {
        return $user->currentHousehold() !== null;
    }

    /**
     * Members of the transaction's household may update it.
     */
    public function update(User $user, Transaction $transaction): bool
    {
        return $this->belongsToUsersHousehold($user, $transaction);
    }

    /**
     * Members of the transaction's household may delete it, unless it is
     * flagged; unflagging (an update) makes it deletable again. Global admins
     * may delete flagged transactions too (Gate::before).
     */
    public function delete(User $user, Transaction $transaction): bool
    {
        return $this->belongsToUsersHousehold($user, $transaction)
            && $transaction->flagged_at === null;
    }

    /**
     * Determine whether the transaction belongs to the user's current household.
     */
    private function belongsToUsersHousehold(User $user, Transaction $transaction): bool
    {
        return $user->currentHousehold()?->id === $transaction->household_id;
    }
}
