<?php

namespace App\Concerns;

use App\Models\Household;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

trait TransferValidationRules
{
    /**
     * Largest amount that can be transferred: 99,999,999.99 in cents.
     */
    private const int MAX_TRANSFER_IN_CENTS = 9_999_999_999;

    /**
     * Get the rules for recording or updating a transfer in $household.
     *
     * - Sender and receiver must both be members of the household.
     * - Sender and receiver must be different people.
     * - The amount is entered as positive cents.
     *
     * @return array<string, array<int, Exists|ValidationRule|string>>
     */
    protected function transferRules(Household $household): array
    {
        $isMember = fn (): Exists => Rule::exists('household_user', 'user_id')->where('household_id', $household->id);

        return [
            'from_user_id' => ['required', 'integer', $isMember()],
            'to_user_id' => ['required', 'integer', 'different:from_user_id', $isMember()],
            'amount' => ['required', 'integer', 'min:1', 'max:'.self::MAX_TRANSFER_IN_CENTS],
            'date' => ['required', 'date_format:Y-m-d'],
            'description' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * Custom messages for the transfer rules.
     *
     * @return array<string, string>
     */
    protected function transferMessages(): array
    {
        return [
            'to_user_id.different' => __('The sender and receiver must be different members.'),
            'from_user_id.exists' => __('The sender must be a member of your household.'),
            'to_user_id.exists' => __('The receiver must be a member of your household.'),
        ];
    }

    /**
     * The validated input in the shape the transfer actions expect.
     *
     * Only for Form Requests using this trait.
     *
     * @return array{from_user_id: int, to_user_id: int, amount: int, date: string, description: string|null}
     */
    public function transferData(): array
    {
        $validated = $this->safe();

        return [
            'from_user_id' => $validated->integer('from_user_id'),
            'to_user_id' => $validated->integer('to_user_id'),
            'amount' => $validated->integer('amount'),
            'date' => $validated->string('date')->toString(),
            'description' => $validated->filled('description') ? $validated->string('description')->toString() : null,
        ];
    }
}
