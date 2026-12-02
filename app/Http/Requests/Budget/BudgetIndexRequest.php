<?php

namespace App\Http\Requests\Budget;

use App\Models\Budget;
use App\Models\Household;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class BudgetIndexRequest extends FormRequest
{
    /**
     * A user with a household may see its budgets (BudgetPolicy::viewAny).
     */
    public function authorize(): bool
    {
        return $this->user()->can('viewAny', Budget::class)
            && $this->user()->currentHousehold() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'month' => ['nullable', 'date_format:Y-m'],
        ];
    }

    /**
     * The month to show, the current one by default, as its 1st day.
     */
    public function month(): CarbonImmutable
    {
        $validated = $this->safe();

        $month = $validated->filled('month')
            ? CarbonImmutable::createFromFormat('!Y-m', $validated->string('month')->toString())
            : null;

        return ($month ?: CarbonImmutable::now())->startOfMonth();
    }

    /**
     * The household whose budgets are shown; authorize() guarantees it exists.
     */
    public function household(): Household
    {
        return $this->user()->currentHousehold() ?? abort(403);
    }
}
