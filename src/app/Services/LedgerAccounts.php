<?php

namespace App\Services;

use App\Models\Account;
use RuntimeException;

class LedgerAccounts
{
    public const CASH = '1000';

    public const BANK = '1010';

    public const RECEIVABLE = '1100';

    public const INVENTORY = '1200';

    public const INPUT_VAT = '1300';

    public const PAYABLE = '2000';

    public const OUTPUT_VAT = '2100';

    public const VAT_CONTROL = '2200';

    public const CAPITAL = '3000';

    public const RETAINED_EARNINGS = '3100';

    public const OPENING_BALANCE_EQUITY = '3200';

    public const SALES = '4000';

    public const SALES_RETURNS = '4100';

    public const COST_OF_SALES = '5000';

    public const OPERATING_EXPENSES = '6000';

    public const DEPRECIATION = '7000';

    public const FX_GAIN_LOSS = '8000';

    public function byCode(string $code): Account
    {
        $account = Account::query()->where('code', $code)->first();

        if (! $account) {
            throw new RuntimeException("Required ledger account {$code} is missing. Run the chart of accounts seeder.");
        }

        return $account;
    }

    public function optional(string $code): ?Account
    {
        return Account::query()->where('code', $code)->first();
    }

    public function receivable(): Account
    {
        return $this->byCode(self::RECEIVABLE);
    }

    public function payable(): Account
    {
        return $this->byCode(self::PAYABLE);
    }

    public function outputVat(): Account
    {
        return $this->byCode(self::OUTPUT_VAT);
    }

    public function inputVat(): Account
    {
        return $this->byCode(self::INPUT_VAT);
    }
}
