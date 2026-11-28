<?php

namespace App\Support;

use App\Models\Account;
use App\Models\JournalLine;

final class LedgerBalance
{
    /**
     * Signed General Ledger balance of an account, based on its normal balance.
     */
    public static function for(Account|int $account): string
    {
        $account = $account instanceof Account ? $account : Account::findOrFail($account);

        $totals = JournalLine::query()
            ->where('account_id', $account->id)
            ->selectRaw('COALESCE(SUM(debit), 0) as debits, COALESCE(SUM(credit), 0) as credits')
            ->first();

        $debits = number_format((float) $totals->debits, 2, '.', '');
        $credits = number_format((float) $totals->credits, 2, '.', '');

        return $account->normal_balance === Account::NORMAL_DEBIT
            ? bcsub($debits, $credits, 2)
            : bcsub($credits, $debits, 2);
    }
}
