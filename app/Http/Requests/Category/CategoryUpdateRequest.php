<?php

namespace App\Http\Requests\Category;

use App\Concerns\CategoryValidationRules;
use App\Models\Category;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CategoryUpdateRequest extends FormRequest
{
    use CategoryValidationRules;

    /**
     * Only members of the category's household may update it (CategoryPolicy::update).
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
        return $this->categoryRules($this->category()->household, $this->all(), $this->category());
    }

    /**
     * The category being updated, from the {category} route parameter.
     */
    public function category(): Category
    {
        $category = $this->route('category');

        return $category instanceof Category ? $category : abort(404);
    }
}
