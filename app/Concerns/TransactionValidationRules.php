<?php

namespace App\Concerns;

use App\Models\Category;
use App\Models\Household;
use App\Models\Transaction;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Query\Builder;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

trait TransactionValidationRules
{
    /**
     * Largest amount that can be entered: 99,999,999.99 in cents.
     */
    private const int MAX_AMOUNT_IN_CENTS = 9_999_999_999;

    /**
     * Get the rules for recording a transaction, or updating $transaction.
     *
     * - The member (whose money it is) must belong to the household.
     * - The category must be an active category of the household; when
     *   editing, the transaction's current category stays allowed even if it
     *   was archived since.
     * - The amount is entered as positive cents; the category type and the
     *   refund flag decide the sign.
     *
     * @return array<string, array<int, Exists|ValidationRule|string>>
     */
    protected function transactionRules(Household $household, ?Transaction $transaction = null): array
    {
        return [
            'user_id' => [
                'required',
                'integer',
                Rule::exists('household_user', 'user_id')->where('household_id', $household->id),
            ],
            'category_id' => [
                'required',
                'integer',
                Rule::exists(Category::class, 'id')
                    ->where('household_id', $household->id)
                    ->where(fn (Builder $query) => $query
                        ->whereNull('archived_at')
                        ->when($transaction, fn (Builder $query) => $query->orWhere('id', $transaction?->category_id))),
            ],
            'date' => ['required', 'date_format:Y-m-d'],
            'amount' => ['required', 'integer', 'min:1', 'max:'.self::MAX_AMOUNT_IN_CENTS],
            'description' => ['nullable', 'string', 'max:255'],
            'is_refund' => ['boolean'],
        ];
    }

    /**
     * The validated input in the shape the transaction actions expect.
     *
     * Only for Form Requests using this trait.
     *
     * @return array{user_id: int, category_id: int, date: string, amount: int, description: string|null, is_refund: bool}
     */
    public function transactionData(): array
    {
        $validated = $this->safe();

        return [
            'user_id' => $validated->integer('user_id'),
            'category_id' => $validated->integer('category_id'),
            'date' => $validated->string('date')->toString(),
            'amount' => $validated->integer('amount'),
            'description' => $validated->filled('description') ? $validated->string('description')->toString() : null,
            'is_refund' => $validated->boolean('is_refund'),
        ];
    }
}
