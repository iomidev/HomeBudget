<?php

namespace App\Actions\Transfer;

use App\Models\Household;
use InvalidArgumentException;

final class EnsureValidTransfer
{
    /**
     * Check the rules every transfer must follow, whoever calls the actions:
     * sender and receiver are different members of the household, and the
     * amount is positive.
     *
     * @param  array{from_user_id: int, to_user_id: int, amount: int}  $input
     *
     * @throws InvalidArgumentException when a rule is broken
     */
    public function handle(Household $household, array $input): void
    {
        if ($input['from_user_id'] === $input['to_user_id']) {
            throw new InvalidArgumentException('The sender and receiver must be different members.');
        }

        $memberCount = $household->members()
            ->whereKey([$input['from_user_id'], $input['to_user_id']])
            ->count();

        if ($memberCount !== 2) {
            throw new InvalidArgumentException('The sender and receiver must be members of the household.');
        }

        if ($input['amount'] <= 0) {
            throw new InvalidArgumentException('The amount must be greater than 0.');
        }
    }
}
