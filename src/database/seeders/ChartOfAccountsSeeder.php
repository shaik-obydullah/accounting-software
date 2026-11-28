<?php

namespace Database\Seeders;

use App\Models\Account;
use Illuminate\Database\Seeder;

class ChartOfAccountsSeeder extends Seeder
{
    /**
     * Seed a basic chart of accounts with one account per account type.
     */
    public function run(): void
    {
        $accounts = [
            [
                'code' => '1000',
                'name' => 'Cash',
                'type' => Account::TYPE_ASSET,
                'description' => 'Main cash account.',
            ],
            [
                'code' => '2000',
                'name' => 'Accounts Payable',
                'type' => Account::TYPE_LIABILITY,
                'description' => 'Amounts owed to suppliers.',
            ],
            [
                'code' => '3000',
                'name' => "Owner's Capital",
                'type' => Account::TYPE_EQUITY,
                'description' => 'Owner contributions and retained capital.',
            ],
            [
                'code' => '4000',
                'name' => 'Sales Revenue',
                'type' => Account::TYPE_INCOME,
                'description' => 'Revenue from sales.',
            ],
            [
                'code' => '5000',
                'name' => 'Operating Expenses',
                'type' => Account::TYPE_EXPENSE,
                'description' => 'General operating expenses.',
            ],
        ];

        foreach ($accounts as $account) {
            $type = $account['type'];

            Account::firstOrCreate(
                ['code' => $account['code']],
                [
                    'name' => $account['name'],
                    'type' => $type,
                    'normal_balance' => Account::normalBalanceForType($type),
                    'financial_statement_classification' => Account::classificationForType($type),
                    'parent_id' => null,
                    'description' => $account['description'],
                    'is_active' => true,
                ],
            );
        }
    }
}
