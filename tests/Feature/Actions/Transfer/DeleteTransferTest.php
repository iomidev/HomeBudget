<?php

use App\Actions\Transfer\DeleteTransfer;
use App\Models\Transfer;

it('deletes the transfer', function () {
    $transfer = Transfer::factory()->create();

    app(DeleteTransfer::class)->handle($transfer);

    $this->assertModelMissing($transfer);
});
