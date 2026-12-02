<?php

namespace App\Actions\Transfer;

use App\Models\Transfer;

final class DeleteTransfer
{
    /**
     * Delete the transfer. TransferPolicy::delete decides whether that is allowed.
     */
    public function handle(Transfer $transfer): void
    {
        $transfer->delete();
    }
}
