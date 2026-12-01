<?php

namespace App\Actions\Transfer;

use App\Models\Transfer;
use InvalidArgumentException;

final class UpdateTransfer
{
    public function __construct(private EnsureValidTransfer $ensureValidTransfer) {}

    /**
     * Change a transfer; created_by stays the user who first entered it.
     *
     * @param  array{from_user_id: int, to_user_id: int, amount: int, date: string, description: string|null}  $input  amount in positive cents, date as Y-m-d
     *
     * @throws InvalidArgumentException when sender or receiver are not two different members, or the amount is not positive
     */
    public function handle(Transfer $transfer, array $input): Transfer
    {
        $this->ensureValidTransfer->handle($transfer->household, $input);

        $transfer->update([
            'from_user_id' => $input['from_user_id'],
            'to_user_id' => $input['to_user_id'],
            'amount' => $input['amount'],
            'date' => $input['date'],
            'description' => $input['description'],
        ]);

        return $transfer;
    }
}
