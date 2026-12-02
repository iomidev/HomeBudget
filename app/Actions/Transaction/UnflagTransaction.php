<?php

namespace App\Actions\Transaction;

use App\Models\Transaction;

final class UnflagTransaction
{
    /**
     * Remove the flag, which makes the transaction deletable again.
     */
    public function handle(Transaction $transaction): void
    {
        $transaction->flagged_at = null;
        $transaction->save();
    }
}
