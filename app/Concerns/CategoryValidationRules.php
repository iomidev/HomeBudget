<?php

namespace App\Concerns;

use App\Enums\CategoryType;
use App\Models\Category;
use App\Models\Household;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\Rules\Unique;
use UnexpectedValueException;

trait CategoryValidationRules
{
    /**
     * Get the rules for creating a category, or updating $category.
     *
     * - Categories are at most two levels deep: a parent must be a main
     *   category of the same household, and a category that has
     *   subcategories cannot become a subcategory itself.
     * - A subcategory has the same type as its parent, and a main category
     *   with subcategories cannot change its type.
     * - Names are unique among siblings: among the household's main
     *   categories, or among the subcategories of one parent. The database
     *   index cannot enforce this for main categories (NULL parent_id).
     *
     * @param  array<string, mixed>  $data  the request input
     * @return array<string, array<int, Closure|Enum|Exists|Unique|ValidationRule|string>>
     */
    protected function categoryRules(Household $household, array $data, ?Category $category = null): array
    {
        $parentId = isset($data['parent_id']) && is_numeric($data['parent_id']) ? (int) $data['parent_id'] : null;
        $hasChildren = $category !== null && $category->children()->exists();
        $lockedType = $hasChildren ? $category->type : null;

        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique(Category::class, 'name')
                    ->where('household_id', $household->id)
                    ->where(fn ($query) => $parentId === null
                        ? $query->whereNull('parent_id')
                        : $query->where('parent_id', $parentId))
                    ->ignore($category?->id),
            ],
            'type' => [
                'required',
                Rule::enum(CategoryType::class),
                function (string $attribute, mixed $value, Closure $fail) use ($lockedType): void {
                    if ($lockedType !== null && $value !== $lockedType->value) {
                        $fail(__('The type of a category with subcategories cannot be changed.'));
                    }
                },
            ],
            'parent_id' => [
                'nullable',
                'integer',
                Rule::exists(Category::class, 'id')
                    ->where('household_id', $household->id)
                    ->whereNull('parent_id'),
                function (string $attribute, mixed $value, Closure $fail) use ($category, $hasChildren, $household, $data, $parentId): void {
                    if ($category !== null && $parentId === $category->id) {
                        $fail(__('A category cannot be its own parent.'));

                        return;
                    }

                    if ($hasChildren) {
                        $fail(__('A category with subcategories cannot become a subcategory.'));

                        return;
                    }

                    $parent = $parentId === null ? null : Category::forHousehold($household)->find($parentId);

                    if ($parent !== null && ($data['type'] ?? null) !== $parent->type->value) {
                        $fail(__('A subcategory must have the same type as its main category.'));
                    }
                },
            ],
        ];
    }

    /**
     * The validated input in the shape the category actions expect.
     *
     * Only for Form Requests using this trait.
     *
     * @return array{name: string, type: CategoryType, parent_id: int|null}
     */
    public function categoryData(): array
    {
        $validated = $this->safe();

        return [
            'name' => $validated->string('name')->toString(),
            'type' => $validated->enum('type', CategoryType::class)
                ?? throw new UnexpectedValueException('The category type is validated as required.'),
            'parent_id' => $validated->filled('parent_id') ? $validated->integer('parent_id') : null,
        ];
    }
}
