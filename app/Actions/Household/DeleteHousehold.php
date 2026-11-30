<?php

namespace App\Actions\Household;

use App\Actions\User\DeleteUserAccount;
use App\Enums\UserRole;
use App\Models\Household;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class DeleteHousehold
{
    public function __construct(private DeleteUserAccount $deleteUserAccount) {}

    /**
     * Delete the household, its data and the accounts of its members.
     *
     * Every member is deleted, owner included, except admins: an admin who
     * belonged to the household only loses the membership. Budget data with
     * a household_id is removed by its cascading foreign key. Remaining
     * transactions (e.g. an admin's) are deleted first, because their
     * category_id restricts the cascade from deleting the categories.
     *
     * @return list<int> ids of the user accounts that were deleted
     *
     * @throws \Throwable
     */
    public function handle(Household $household): array
    {
        return DB::transaction(function () use ($household): array {
            $deletedUserIds = [];

            $household->members()
                ->where('users.role', '!=', UserRole::Admin->value)
                ->get()
                ->each(function (User $member) use (&$deletedUserIds): void {
                    $this->deleteUserAccount->handle($member);
                    $deletedUserIds[] = $member->id;
                });

            Transaction::forHousehold($household)->delete();

            $household->delete();

            return $deletedUserIds;
        });
    }
}
