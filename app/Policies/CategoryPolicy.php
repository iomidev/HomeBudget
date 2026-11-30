<?php

namespace App\Policies;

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
     * Members may delete a category only while nothing depends on it: a main
     * category with subcategories must be archived instead. Once transactions
     * exist (milestone 4), a category they use must be archived as well.
     *
     * Uses already loaded children when present, so checking every category
     * of a list does not run one query each.
     */
    public function delete(User $user, Category $category): bool
    {
        $hasChildren = $category->relationLoaded('children')
            ? $category->children->isNotEmpty()
            : $category->children()->exists();

        return $this->belongsToUsersHousehold($user, $category) && ! $hasChildren;
    }

    /**
     * Determine whether the category belongs to the user's current household.
     */
    private function belongsToUsersHousehold(User $user, Category $category): bool
    {
        return $user->currentHousehold()?->id === $category->household_id;
    }
}
