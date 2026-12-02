<?php

namespace App\Actions\Transaction;

use App\Models\Transaction;

final class FlagTransaction
{
    /**
     * Flag the transaction so it can no longer be deleted. Flagging an
     * already flagged transaction keeps its original date.
     */
    public function handle(Transaction $transaction): void
    {
        if ($transaction->flagged_at !== null) {
            return;
        }

        $transaction->flagged_at = now();
        $transaction->save();
    }
}
