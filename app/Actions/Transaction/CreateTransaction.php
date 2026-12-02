<?php

namespace App\Actions\Transaction;

use App\Models\Category;
use App\Models\Household;
use App\Models\Transaction;
use App\Models\User;
use InvalidArgumentException;

final class CreateTransaction
{
    /**
     * Record a transaction in the household.
     *
     * The user enters a positive amount; the category type decides the sign
     * (CategoryType::signedAmount), and is_refund reverses it.
     *
     * @param  array{user_id: int, category_id: int, date: string, amount: int, description: string|null, is_refund: bool}  $input  amount in positive cents, date as Y-m-d
     *
     * @throws InvalidArgumentException when the member or category is not part of the household, or the amount is not positive
     */
    public function handle(Household $household, User $createdBy, array $input): Transaction
    {
        $category = $this->categoryOf($household, $input['category_id']);
        $this->ensureMember($household, $input['user_id']);

        $transaction = new Transaction([
            'user_id' => $input['user_id'],
            'category_id' => $category->id,
            'date' => $input['date'],
            'amount' => $category->type->signedAmount($input['amount'], $input['is_refund']),
            'description' => $input['description'],
        ]);
        $transaction->household()->associate($household);
        $transaction->created_by = $createdBy->id;
        $transaction->save();

        return $transaction;
    }

    /**
     * The category, which must belong to the household.
     */
    private function categoryOf(Household $household, int $categoryId): Category
    {
        return Category::forHousehold($household)->find($categoryId)
            ?? throw new InvalidArgumentException('The category does not belong to the household.');
    }

    /**
     * The member whose money it is must belong to the household.
     */
    private function ensureMember(Household $household, int $userId): void
    {
        if (! $household->members()->whereKey($userId)->exists()) {
            throw new InvalidArgumentException('The member does not belong to the household.');
        }
    }
}
