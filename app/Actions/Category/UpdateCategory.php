<?php

namespace App\Actions\Category;

use App\Enums\CategoryType;
use App\Models\Category;

final class UpdateCategory
{
    /**
     * Change the category's name, type or main category.
     *
     * @param  array{name: string, type: CategoryType, parent_id: int|null}  $input
     */
    public function handle(Category $category, array $input): Category
    {
        $category->update([
            'name' => $input['name'],
            'type' => $input['type'],
            'parent_id' => $input['parent_id'],
        ]);

        return $category;
    }
}
