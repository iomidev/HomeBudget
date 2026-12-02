<?php

namespace App\Actions\Category;

use App\Enums\CategoryType;
use App\Models\Category;
use App\Models\Household;

final class CreateCategory
{
    /**
     * Create a main category, or a subcategory when parent_id is given.
     *
     * @param  array{name: string, type: CategoryType, parent_id: int|null}  $input
     */
    public function handle(Household $household, array $input): Category
    {
        $category = new Category([
            'name' => $input['name'],
            'type' => $input['type'],
            'parent_id' => $input['parent_id'],
        ]);
        $category->household()->associate($household);
        $category->save();

        return $category;
    }
}
