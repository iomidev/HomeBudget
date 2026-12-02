<?php

namespace App\Http\Requests\Category;

use App\Models\Category;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class CategoryUnarchiveRequest extends FormRequest
{
    /**
     * Unarchiving is an update, so members of the category's household may
     * do it (CategoryPolicy::update).
     */
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->category());
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [];
    }

    /**
     * A subcategory can only be restored while its main category is active.
     *
     * @return array<int, Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->category()->parent?->archived_at !== null) {
                    $validator->errors()->add('category', __('Unarchive the main category first.'));
                }
            },
        ];
    }

    /**
     * The category to unarchive, from the {category} route parameter.
     */
    public function category(): Category
    {
        $category = $this->route('category');

        return $category instanceof Category ? $category : abort(404);
    }
}
