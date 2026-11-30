<?php

namespace App\Actions\Category;

use App\Enums\CategoryType;
use App\Models\Household;

final class SeedDefaultCategories
{
    /**
     * The starter categories every new household gets, as name => type.
     *
     * @var array<string, CategoryType>
     */
    private const array DEFAULTS = [
        'Salary' => CategoryType::Income,
        'Rent' => CategoryType::Expense,
        'Supermarket' => CategoryType::Expense,
    ];

    /**
     * Give the household its starter main categories.
     *
     * Safe to run more than once: a default the household already has (as a
     * main category of that name) is left as it is, not duplicated.
     */
    public function handle(Household $household): void
    {
        foreach (self::DEFAULTS as $name => $type) {
            $household->categories()
                ->whereNull('parent_id')
                ->firstOrCreate(['name' => $name], ['type' => $type]);
        }
    }
}
