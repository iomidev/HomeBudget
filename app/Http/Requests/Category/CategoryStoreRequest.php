<?php

namespace App\Http\Requests\Category;

use App\Concerns\CategoryValidationRules;
use App\Models\Category;
use App\Models\Household;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CategoryStoreRequest extends FormRequest
{
    use CategoryValidationRules;

    /**
     * A user with a household may create categories in it (CategoryPolicy::create).
     */
    public function authorize(): bool
    {
        return $this->user()->currentHousehold() !== null
            && $this->user()->can('create', Category::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->categoryRules($this->household(), $this->all());
    }

    /**
     * The household the category is created in; authorize() guarantees it exists.
     */
    public function household(): Household
    {
        return $this->user()->currentHousehold() ?? abort(403);
    }
}
