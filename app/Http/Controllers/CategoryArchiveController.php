<?php

namespace App\Http\Controllers;

use App\Actions\Category\ArchiveCategory;
use App\Actions\Category\UnarchiveCategory;
use App\Http\Requests\Category\CategoryArchiveRequest;
use App\Http\Requests\Category\CategoryUnarchiveRequest;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class CategoryArchiveController extends Controller
{
    /**
     * Archive a category (and, for a main category, its subcategories).
     */
    public function store(CategoryArchiveRequest $request, Category $category, ArchiveCategory $archiveCategory): RedirectResponse
    {
        $archiveCategory->handle($category);

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':name was archived.', ['name' => $category->name])]);

        return to_route('categories.index');
    }

    /**
     * Make an archived category active again.
     */
    public function destroy(CategoryUnarchiveRequest $request, Category $category, UnarchiveCategory $unarchiveCategory): RedirectResponse
    {
        $unarchiveCategory->handle($category);

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':name is active again.', ['name' => $category->name])]);

        return to_route('categories.index');
    }
}
