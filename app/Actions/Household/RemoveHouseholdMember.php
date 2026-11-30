<?php

namespace App\Actions\Household;

use App\Actions\User\DeleteUserAccount;
use App\Models\Household;
use App\Models\User;
use InvalidArgumentException;

final class RemoveHouseholdMember
{
    public function __construct(private DeleteUserAccount $deleteUserAccount) {}

    /**
     * Remove a member from the household by deleting their account.
     *
     * The owner can never be removed.
     *
     * @throws InvalidArgumentException when the user is the owner or not a member
     * @throws \Throwable
     */
    public function handle(Household $household, User $member): void
    {
        if ($household->user_id === $member->id) {
            throw new InvalidArgumentException('The owner of a household cannot be removed from it.');
        }

        if (! $household->members()->whereKey($member->id)->exists()) {
            throw new InvalidArgumentException('The user is not a member of this household.');
        }

        $this->deleteUserAccount->handle($member);
    }
}
