<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\User;

/**
 * Every member of a household (owner or member) manages its categories
 * together. Global admins are allowed everything in Gate::before
 * (AppServiceProvider).
 */
class CategoryPolicy
{
    /**
     * A user with a household may list its categories.
     */
    public function viewAny(User $user): bool
    {
        return $user->currentHousehold() !== null;
    }

    /**
     * Members of the category's household may view it.
     */
    public function view(User $user, Category $category): bool
    {
        return $this->belongsToUsersHousehold($user, $category);
    }

    /**
     * A user with a household may create categories in it.
     */
    public function create(User $user): bool
    {
        return $user->currentHousehold() !== null;
    }

    /**
     * Members of the category's household may update it, archiving included.
     */
    public function update(User $user, Category $category): bool
    {
        return $this->belongsToUsersHousehold($user, $category);
    }

    /**
     * Members, and global admins for any household, may delete a category
     * only while nothing depends on it: a main category with subcategories,
     * or a category used by transactions, must be archived instead. This is
     * the one ability Gate::before leaves to the policy for admins.
     *
     * Uses already loaded children and a preloaded transactions_exists flag
     * (withExists('transactions')) when present, so checking every category
     * of a list does not run queries for each.
     */
    public function delete(User $user, Category $category): bool
    {
        if ($user->role !== UserRole::Admin && ! $this->belongsToUsersHousehold($user, $category)) {
            return false;
        }

        $hasChildren = $category->relationLoaded('children')
            ? $category->children->isNotEmpty()
            : $category->children()->exists();

        $hasTransactions = $category->hasAttribute('transactions_exists')
            ? (bool) $category->getAttribute('transactions_exists')
            : $category->transactions()->exists();

        return ! $hasChildren && ! $hasTransactions;
    }

    /**
     * Determine whether the category belongs to the user's current household.
     */
    private function belongsToUsersHousehold(User $user, Category $category): bool
    {
        return $user->currentHousehold()?->id === $category->household_id;
    }
}
