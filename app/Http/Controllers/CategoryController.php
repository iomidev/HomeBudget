<?php

namespace App\Http\Controllers;

use App\Actions\Category\CreateCategory;
use App\Actions\Category\DeleteCategory;
use App\Actions\Category\UpdateCategory;
use App\Http\Requests\Category\CategoryDestroyRequest;
use App\Http\Requests\Category\CategoryStoreRequest;
use App\Http\Requests\Category\CategoryUpdateRequest;
use App\Models\Category;
use App\Models\Household;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class CategoryController extends Controller
{
    /**
     * List the household's main categories with their subcategories beneath.
     */
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Category::class);

        $user = $request->user();

        $categories = Category::forHousehold($user->currentHousehold())
            ->whereNull('parent_id')
            ->withExists('transactions')
            ->with([
                'children' => fn ($query) => $query->withExists('transactions')->orderBy('name')->orderBy('id'),
                'children.children',
            ])
            ->orderBy('name')
            ->orderBy('id')
            ->get();

        return Inertia::render('categories/Index', [
            'categories' => $categories->map(fn (Category $category) => [
                ...$this->present($category, $user),
                'children' => $category->children->map(fn (Category $child) => $this->present($child, $user))->values(),
            ])->values(),
            'canCreate' => $user->can('create', Category::class),
        ]);
    }

    /**
     * Show the form for creating a category.
     */
    public function create(Request $request): Response
    {
        Gate::authorize('create', Category::class);

        return Inertia::render('categories/Create', [
            'parents' => $this->parentOptions($request->user()->currentHousehold()),
        ]);
    }

    /**
     * Store a new category.
     */
    public function store(CategoryStoreRequest $request, CreateCategory $createCategory): RedirectResponse
    {
        $category = $createCategory->handle($request->household(), $request->categoryData());

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':name was created.', ['name' => $category->name])]);

        return to_route('categories.index');
    }

    /**
     * Show the form for editing a category.
     */
    public function edit(Category $category): Response
    {
        Gate::authorize('update', $category);

        return Inertia::render('categories/Edit', [
            'category' => [
                ...$category->only(['id', 'name', 'type', 'parent_id']),
                'has_children' => $category->children()->exists(),
            ],
            'parents' => $this->parentOptions($category->household, except: $category),
        ]);
    }

    /**
     * Update a category.
     */
    public function update(CategoryUpdateRequest $request, Category $category, UpdateCategory $updateCategory): RedirectResponse
    {
        $updateCategory->handle($category, $request->categoryData());

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':name was updated.', ['name' => $category->name])]);

        return to_route('categories.index');
    }

    /**
     * Delete a category.
     */
    public function destroy(CategoryDestroyRequest $request, Category $category, DeleteCategory $deleteCategory): RedirectResponse
    {
        $deleteCategory->handle($category);

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':name was deleted.', ['name' => $category->name])]);

        return to_route('categories.index');
    }

    /**
     * The fields of a category that the list page shows.
     *
     * @return array{id: int, name: string, type: string, archived: bool, can_delete: bool, can_update: bool}
     */
    private function present(Category $category, User $user): array
    {
        return [
            'id' => $category->id,
            'name' => $category->name,
            'type' => $category->type->value,
            'archived' => $category->archived_at !== null,
            'can_delete' => $user->can('delete', $category),
            'can_update' => $user->can('update', $category),
        ];
    }

    /**
     * Main categories that a category may be placed under: active ones of the
     * household, optionally without the category being edited.
     *
     * @return array<int, array{id: int, name: string, type: string}>
     */
    private function parentOptions(?Household $household, ?Category $except = null): array
    {
        return Category::forHousehold($household)
            ->whereNull('parent_id')
            ->active()
            ->when($except, fn ($query) => $query->whereKeyNot($except->id))
            ->orderBy('name')
            ->orderBy('id')
            ->get()
            ->map(fn (Category $category) => [
                'id' => $category->id,
                'name' => $category->name,
                'type' => $category->type->value,
            ])
            ->values()
            ->all();
    }
}
