<?php

use App\Actions\Transaction\FlagTransaction;
use App\Models\Transaction;

it('flags the transaction', function () {
    $transaction = Transaction::factory()->create();

    app(FlagTransaction::class)->handle($transaction);

    expect($transaction->fresh()->flagged_at)->not->toBeNull();
});

it('keeps the original date when flagging again', function () {
    $flaggedAt = now()->subWeek()->startOfSecond();
    $transaction = Transaction::factory()->create(['flagged_at' => $flaggedAt]);

    app(FlagTransaction::class)->handle($transaction);

    expect($transaction->fresh()->flagged_at->equalTo($flaggedAt))->toBeTrue();
});
