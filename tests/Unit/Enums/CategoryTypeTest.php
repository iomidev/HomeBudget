<?php

use App\Enums\CategoryType;

it('derives the sign of the stored amount from the category type and refund flag', function (CategoryType $type, bool $isRefund, int $expected) {
    expect($type->signedAmount(1250, $isRefund))->toBe($expected);
})->with([
    'expense is money out' => [CategoryType::Expense, false, -1250],
    'expense refund is money back' => [CategoryType::Expense, true, 1250],
    'income is money in' => [CategoryType::Income, false, 1250],
    'income refund is money out' => [CategoryType::Income, true, -1250],
]);

it('rejects an entered amount that is not positive', function (int $cents) {
    expect(fn () => CategoryType::Expense->signedAmount($cents))->toThrow(InvalidArgumentException::class);
})->with([
    'zero' => 0,
    'negative' => -500,
]);
