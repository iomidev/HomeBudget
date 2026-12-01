<?php

namespace App\Actions\Transfer;

use App\Models\Household;
use App\Models\Transfer;
use App\Models\User;
use InvalidArgumentException;

final class CreateTransfer
{
    public function __construct(private EnsureValidTransfer $ensureValidTransfer) {}

    /**
     * Record money moved from one member of the household to another.
     *
     * @param  array{from_user_id: int, to_user_id: int, amount: int, date: string, description: string|null}  $input  amount in positive cents, date as Y-m-d
     *
     * @throws InvalidArgumentException when sender or receiver are not two different members, or the amount is not positive
     */
    public function handle(Household $household, User $createdBy, array $input): Transfer
    {
        $this->ensureValidTransfer->handle($household, $input);

        $transfer = new Transfer([
            'from_user_id' => $input['from_user_id'],
            'to_user_id' => $input['to_user_id'],
            'amount' => $input['amount'],
            'date' => $input['date'],
            'description' => $input['description'],
        ]);
        $transfer->household()->associate($household);
        $transfer->created_by = $createdBy->id;
        $transfer->save();

        return $transfer;
    }
}
