<?php

namespace App\Queries;

use App\Enums\CategoryType;
use App\Models\Household;
use App\Models\Transaction;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * A household's income and spending in a month, in total and per member.
 *
 * - income: the sum of transactions in income categories (a refunded
 *   income, stored negative, reduces it).
 * - spending: expenses minus refunds in expense categories, the same as
 *   BudgetVsActual's spent.
 * - Members are the person whose money a transaction is (user_id).
 * - Transfers between members are never included.
 *
 * @phpstan-type MemberLine array{id: int, name: string, income: int, spending: int}
 * @phpstan-type Summary array{income: int, spending: int, net: int, members: array<int, MemberLine>}
 */
final class MonthlyIncomeAndSpending
{
    /**
     * The month's totals and one line per member of the household,
     * alphabetically, including members without transactions.
     *
     * @return Summary
     */
    public function forMonth(Household $household, CarbonImmutable $month): array
    {
        $sums = $this->sumsPerMemberAndType($household, $month->startOfMonth());

        $amountFor = fn (int $userId, CategoryType $type): int => (int) ($sums->get("{$userId}|{$type->value}") ?? 0);

        $members = $household->members()
            ->orderBy('users.name')
            ->orderBy('users.id')
            ->get(['users.id', 'users.name'])
            ->map(fn (User $member): array => [
                'id' => $member->id,
                'name' => $member->name,
                'income' => $amountFor($member->id, CategoryType::Income),
                'spending' => -$amountFor($member->id, CategoryType::Expense),
            ])
            ->values()
            ->all();

        $income = (int) $sums->filter(fn (mixed $sum, string $key): bool => str_ends_with($key, '|'.CategoryType::Income->value))->sum();
        $spending = -(int) $sums->filter(fn (mixed $sum, string $key): bool => str_ends_with($key, '|'.CategoryType::Expense->value))->sum();

        return [
            'income' => $income,
            'spending' => $spending,
            'net' => $income - $spending,
            'members' => $members,
        ];
    }

    /**
     * The summed signed amounts of the month, keyed "user_id|category type".
     * Sums for former members are kept, so the household totals stay complete.
     *
     * @return Collection<string, int>
     */
    private function sumsPerMemberAndType(Household $household, CarbonImmutable $firstOfMonth): Collection
    {
        return Transaction::forHousehold($household)
            ->inMonth($firstOfMonth)
            ->join('categories', 'categories.id', '=', 'transactions.category_id')
            ->groupBy('transactions.user_id', 'categories.type')
            ->selectRaw('transactions.user_id, categories.type, SUM(transactions.amount) as total')
            ->toBase()
            ->get()
            ->mapWithKeys(fn (object $row): array => ["{$row->user_id}|{$row->type}" => (int) $row->total]);
    }
}
