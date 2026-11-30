<?php

namespace App\Http\Requests\Transaction;

use App\Models\Category;
use App\Models\Household;
use App\Models\Transaction;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TransactionIndexRequest extends FormRequest
{
    /**
     * A user with a household may list its transactions (TransactionPolicy::viewAny).
     */
    public function authorize(): bool
    {
        return $this->user()->can('viewAny', Transaction::class)
            && $this->user()->currentHousehold() !== null;
    }

    /**
     * Filters arrive in the query string. The member and category must
     * belong to the user's household.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $household = $this->household();

        return [
            'month' => ['nullable', 'date_format:Y-m'],
            'member' => [
                'nullable',
                'integer',
                Rule::exists('household_user', 'user_id')->where('household_id', $household->id),
            ],
            'category' => [
                'nullable',
                'integer',
                Rule::exists(Category::class, 'id')->where('household_id', $household->id),
            ],
        ];
    }

    /**
     * The validated filters; the month defaults to the current one.
     *
     * @return array{month: CarbonImmutable, user_id: int|null, category_id: int|null}
     */
    public function filters(): array
    {
        $validated = $this->safe();

        $month = $validated->filled('month')
            ? CarbonImmutable::createFromFormat('!Y-m', $validated->string('month')->toString())
            : null;

        return [
            'month' => ($month ?: CarbonImmutable::now())->startOfMonth(),
            'user_id' => $validated->filled('member') ? $validated->integer('member') : null,
            'category_id' => $validated->filled('category') ? $validated->integer('category') : null,
        ];
    }

    /**
     * The household whose transactions are listed; authorize() guarantees it exists.
     */
    public function household(): Household
    {
        return $this->user()->currentHousehold() ?? abort(403);
    }
}
