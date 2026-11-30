<?php

use App\Actions\Transaction\DeleteTransaction;
use App\Models\Transaction;

it('deletes the transaction', function () {
    $transaction = Transaction::factory()->create();

    app(DeleteTransaction::class)->handle($transaction);

    $this->assertModelMissing($transaction);
});
