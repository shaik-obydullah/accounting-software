<?php

namespace App\Support;

use App\Models\Account;
use App\Models\CashbookTransaction;
use Illuminate\Database\Eloquent\Builder;

final class CashbookBalance
{
    /**
     * Closing Cash Book balance of a cash account (voided records excluded).
     */
    public static function for(Account|int $account): string
    {
        return self::sum(self::query($account));
    }

    /**
     * Balance carried forward to a page starting at the given row.
     */
    public static function before(Account|int $account, string $date, int $id): string
    {
        return self::sum(
            self::query($account)
                ->where(function (Builder $query) use ($date, $id) {
                    $query->where('date', '<', $date)
                        ->orWhere(function (Builder $query) use ($date, $id) {
                            $query->where('date', $date)->where('id', '<', $id);
                        });
                })
        );
    }

    /**
     * @param  iterable<CashbookTransaction>  $transactions
     * @return array<int, CashbookTransaction>
     */
    public static function withRunningBalances(iterable $transactions, string $openingBalance = '0.00'): array
    {
        $balance = $openingBalance;
        $rows = [];

        foreach ($transactions as $transaction) {
            if ($transaction->voided_at === null) {
                $balance = self::apply($balance, $transaction->direction, (string) $transaction->amount);
            }

            $transaction->running_balance = $balance;
            $rows[] = $transaction;
        }

        return $rows;
    }

    public static function apply(string $balance, string $direction, string $amount): string
    {
        return $direction === CashbookTransaction::DIRECTION_RECEIPT
            ? bcadd($balance, $amount, 2)
            : bcsub($balance, $amount, 2);
    }

    private static function query(Account|int $account): Builder
    {
        return CashbookTransaction::query()
            ->where('cash_account_id', $account instanceof Account ? $account->id : $account)
            ->notVoided();
    }

    private static function sum(Builder $query): string
    {
        $balance = '0.00';

        $query->select(['direction', 'amount'])
            ->orderBy('date')
            ->orderBy('id')
            ->each(function (CashbookTransaction $transaction) use (&$balance) {
                $balance = self::apply($balance, $transaction->direction, (string) $transaction->amount);
            });

        return $balance;
    }
}
