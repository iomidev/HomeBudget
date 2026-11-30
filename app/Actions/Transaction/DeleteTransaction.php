<?php

namespace App\Actions\Transaction;

use App\Models\Transaction;

final class DeleteTransaction
{
    /**
     * Delete the transaction. TransactionPolicy::delete decides whether that
     * is allowed (members cannot delete flagged transactions).
     */
    public function handle(Transaction $transaction): void
    {
        $transaction->delete();
    }
}
