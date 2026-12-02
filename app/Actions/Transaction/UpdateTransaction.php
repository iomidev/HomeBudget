<?php

namespace App\Actions\Transaction;

use App\Models\Category;
use App\Models\Transaction;
use InvalidArgumentException;

final class UpdateTransaction
{
    /**
     * Change a transaction. The sign is derived again from the (possibly new)
     * category and is_refund; created_by stays the user who first entered it.
     *
     * @param  array{user_id: int, category_id: int, date: string, amount: int, description: string|null, is_refund: bool}  $input  amount in positive cents, date as Y-m-d
     *
     * @throws InvalidArgumentException when the member or category is not part of the transaction's household, or the amount is not positive
     */
    public function handle(Transaction $transaction, array $input): Transaction
    {
        $household = $transaction->household;

        $category = Category::forHousehold($household)->find($input['category_id'])
            ?? throw new InvalidArgumentException('The category does not belong to the household.');

        if (! $household->members()->whereKey($input['user_id'])->exists()) {
            throw new InvalidArgumentException('The member does not belong to the household.');
        }

        $transaction->update([
            'user_id' => $input['user_id'],
            'category_id' => $category->id,
            'date' => $input['date'],
            'amount' => $category->type->signedAmount($input['amount'], $input['is_refund']),
            'description' => $input['description'],
        ]);

        return $transaction;
    }
}
