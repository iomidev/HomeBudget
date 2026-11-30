<?php

namespace App\Enums;

use InvalidArgumentException;

enum CategoryType: string
{
    case Income = 'income';
    case Expense = 'expense';

    /**
     * Turn the positive amount a user entered into the signed amount stored
     * on a transaction: income is money in (positive), an expense is money
     * out (negative). A refund reverses the direction, e.g. money back on an
     * expense category is positive.
     *
     * @param  int  $cents  the entered amount in cents, greater than 0
     *
     * @throws InvalidArgumentException when $cents is not positive
     */
    public function signedAmount(int $cents, bool $isRefund = false): int
    {
        if ($cents <= 0) {
            throw new InvalidArgumentException('The entered amount must be greater than 0.');
        }

        $isMoneyIn = ($this === self::Income) !== $isRefund;

        return $isMoneyIn ? $cents : -$cents;
    }
}
