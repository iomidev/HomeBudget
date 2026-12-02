<?php

namespace App\Actions\Category;

use App\Models\Category;

final class DeleteCategory
{
    /**
     * Delete the category. CategoryPolicy::delete decides whether that is
     * allowed; subcategories of a deleted main category are removed by the
     * cascading parent_id foreign key.
     */
    public function handle(Category $category): void
    {
        $category->delete();
    }
}
