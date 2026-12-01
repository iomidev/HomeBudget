<?php

namespace App\Http\Requests\Budget;

use App\Models\Budget;
use App\Models\Household;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class BudgetCopyRequest extends FormRequest
{
    /**
     * A user with a household may set its budgets (BudgetPolicy::create).
     */
    public function authorize(): bool
    {
        return $this->user()->currentHousehold() !== null
            && $this->user()->can('create', Budget::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'month' => ['required', 'date_format:Y-m'],
        ];
    }

    /**
     * The month to copy into, as its 1st day.
     */
    public function month(): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('!Y-m', $this->safe()->string('month')->toString())
            ?: abort(422);
    }

    /**
     * The household whose budgets are copied; authorize() guarantees it exists.
     */
    public function household(): Household
    {
        return $this->user()->currentHousehold() ?? abort(403);
    }
}
