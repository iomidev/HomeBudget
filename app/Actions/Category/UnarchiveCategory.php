<?php

namespace App\Actions\Category;

use App\Models\Category;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class UnarchiveCategory
{
    /**
     * Make the category active again; for a main category, its
     * subcategories too.
     *
     * A subcategory can only be restored while its main category is active.
     *
     * @throws InvalidArgumentException when the main category is archived
     * @throws \Throwable
     */
    public function handle(Category $category): void
    {
        if ($category->parent?->archived_at !== null) {
            throw new InvalidArgumentException('Unarchive the main category first.');
        }

        DB::transaction(function () use ($category): void {
            $category->children()->whereNotNull('archived_at')->update(['archived_at' => null]);

            $category->archived_at = null;
            $category->save();
        });
    }
}
