<?php

namespace Database\Seeders;

use App\Models\BankAccount;
use App\Services\LedgerAccounts;
use Illuminate\Database\Seeder;

class BankAccountSeeder extends Seeder
{
    public function run(): void
    {
        $ledger = app(LedgerAccounts::class);

        $accounts = [
            ['Business Bank', LedgerAccounts::BANK, BankAccount::TYPE_BANK],
            ['Cash', LedgerAccounts::CASH, BankAccount::TYPE_CASH],
            ['Marketplace Clearing', '1020', BankAccount::TYPE_CLEARING],
        ];

        foreach ($accounts as [$name, $code, $type]) {
            $account = $ledger->optional($code);

            if (! $account) {
                continue;
            }

            BankAccount::updateOrCreate(
                ['account_id' => $account->id],
                ['name' => $name, 'type' => $type, 'is_active' => true],
            );
        }
    }
}
