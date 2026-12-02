<?php

namespace App\Http\Requests\Category;

use App\Models\Category;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CategoryDestroyRequest extends FormRequest
{
    /**
     * Members may delete a category of their household that has no
     * subcategories (CategoryPolicy::delete).
     */
    public function authorize(): bool
    {
        return $this->user()->can('delete', $this->category());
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
     * The category to delete, from the {category} route parameter.
     */
    public function category(): Category
    {
        $category = $this->route('category');

        return $category instanceof Category ? $category : abort(404);
    }
}
