<?php

namespace App\Http\Requests\Budget;

use App\Enums\CategoryType;
use App\Models\Budget;
use App\Models\Category;
use App\Models\Household;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BudgetSetRequest extends FormRequest
{
    /**
     * Largest budget that can be entered: 99,999,999.99 in cents.
     */
    private const int MAX_BUDGET_IN_CENTS = 9_999_999_999;

    /**
     * A user with a household may set its budgets (BudgetPolicy::create; one
     * request creates, changes or removes the budget of a category and month).
     */
    public function authorize(): bool
    {
        return $this->user()->currentHousehold() !== null
            && $this->user()->can('create', Budget::class);
    }

    /**
     * The category must be an expense category of the user's household; an
     * empty amount removes the budget.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'category_id' => [
                'required',
                'integer',
                Rule::exists(Category::class, 'id')
                    ->where('household_id', $this->household()->id)
                    ->where('type', CategoryType::Expense->value),
            ],
            'month' => ['required', 'date_format:Y-m'],
            'amount' => ['nullable', 'integer', 'min:1', 'max:'.self::MAX_BUDGET_IN_CENTS],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'category_id.exists' => __('Budgets can only be set for expense categories of your household.'),
        ];
    }

    /**
     * The validated category.
     */
    public function category(): Category
    {
        return Category::forHousehold($this->household())->findOrFail($this->safe()->integer('category_id'));
    }

    /**
     * The validated month, as its 1st day.
     */
    public function month(): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('!Y-m', $this->safe()->string('month')->toString())
            ?: abort(422);
    }

    /**
     * The validated amount in cents, or null to remove the budget.
     */
    public function amount(): ?int
    {
        return $this->safe()->filled('amount') ? $this->safe()->integer('amount') : null;
    }

    /**
     * The household the budget belongs to; authorize() guarantees it exists.
     */
    public function household(): Household
    {
        return $this->user()->currentHousehold() ?? abort(403);
    }
}
