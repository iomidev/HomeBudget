<?php

use App\Actions\Transaction\UnflagTransaction;
use App\Models\Transaction;

it('removes the flag', function () {
    $transaction = Transaction::factory()->create(['flagged_at' => now()]);

    app(UnflagTransaction::class)->handle($transaction);

    expect($transaction->fresh()->flagged_at)->toBeNull();
});
