<?php

namespace Database\Seeders;

use App\Models\Account;
use Illuminate\Database\Seeder;

class ChartOfAccountsSeeder extends Seeder
{
    /**
     * Seed a UK small-business chart of accounts, including the control
     * accounts the posting engine relies on.
     */
    public function run(): void
    {
        $accounts = [
            ['1000', 'Cash', Account::TYPE_ASSET, Account::GROUP_CURRENT_ASSET, 'Cash', true],
            ['1010', 'Business Bank', Account::TYPE_ASSET, Account::GROUP_CURRENT_ASSET, 'Cash', false],
            ['1020', 'Marketplace Clearing', Account::TYPE_ASSET, Account::GROUP_CURRENT_ASSET, 'Cash', false],
            ['1100', 'Accounts Receivable', Account::TYPE_ASSET, Account::GROUP_CURRENT_ASSET, 'Operating', true],
            ['1200', 'Inventory', Account::TYPE_ASSET, Account::GROUP_CURRENT_ASSET, 'Operating', true],
            ['1300', 'Input VAT', Account::TYPE_ASSET, Account::GROUP_CURRENT_ASSET, 'Operating', true],
            ['1500', 'Office Equipment', Account::TYPE_ASSET, Account::GROUP_FIXED_ASSET, 'Investing', false],
            ['1510', 'Accumulated Depreciation', Account::TYPE_ASSET, Account::GROUP_FIXED_ASSET, 'Operating', false, Account::NORMAL_CREDIT],
            ['2000', 'Accounts Payable', Account::TYPE_LIABILITY, Account::GROUP_CURRENT_LIABILITY, 'Operating', true],
            ['2100', 'Output VAT', Account::TYPE_LIABILITY, Account::GROUP_CURRENT_LIABILITY, 'Operating', true],
            ['2200', 'VAT Control', Account::TYPE_LIABILITY, Account::GROUP_CURRENT_LIABILITY, 'Operating', true],
            ['3000', "Owner's Capital", Account::TYPE_EQUITY, Account::GROUP_EQUITY, 'Financing', false],
            ['3100', 'Retained Earnings', Account::TYPE_EQUITY, Account::GROUP_EQUITY, 'Financing', true],
            ['3200', 'Opening Balance Equity', Account::TYPE_EQUITY, Account::GROUP_EQUITY, 'Financing', true],
            ['3300', 'Dividends and Drawings', Account::TYPE_EQUITY, Account::GROUP_EQUITY, 'Financing', false],
            ['4000', 'Sales Revenue', Account::TYPE_INCOME, Account::GROUP_REVENUE, 'Operating', false],
            ['4100', 'Sales Returns', Account::TYPE_INCOME, Account::GROUP_REVENUE, 'Operating', false, Account::NORMAL_DEBIT],
            ['5000', 'Cost of Sales', Account::TYPE_EXPENSE, Account::GROUP_COST_OF_SALES, 'Operating', false],
            ['6000', 'Operating Expenses', Account::TYPE_EXPENSE, Account::GROUP_OPERATING_EXPENSES, 'Operating', false],
            ['6010', 'Rent', Account::TYPE_EXPENSE, Account::GROUP_OPERATING_EXPENSES, 'Operating', false],
            ['6020', 'Wages and Salaries', Account::TYPE_EXPENSE, Account::GROUP_OPERATING_EXPENSES, 'Operating', false],
            ['6030', 'Software Subscriptions', Account::TYPE_EXPENSE, Account::GROUP_OPERATING_EXPENSES, 'Operating', false],
            ['6040', 'Bank Fees', Account::TYPE_EXPENSE, Account::GROUP_OPERATING_EXPENSES, 'Operating', false],
            ['7000', 'Depreciation Expense', Account::TYPE_EXPENSE, Account::GROUP_OPERATING_EXPENSES, 'Operating', false],
            ['8000', 'FX Gain or Loss', Account::TYPE_INCOME, Account::GROUP_REVENUE, 'Operating', true],
        ];

        foreach ($accounts as $row) {
            [$code, $name, $type, $group, $cashFlow, $isSystem] = $row;
            $normalBalance = $row[6] ?? Account::normalBalanceForType($type);

            Account::updateOrCreate(
                ['code' => $code],
                [
                    'name' => $name,
                    'type' => $type,
                    'normal_balance' => $normalBalance,
                    'financial_statement_classification' => Account::classificationForType($type),
                    'report_group' => $group,
                    'cash_flow_classification' => $cashFlow,
                    'parent_id' => null,
                    'description' => null,
                    'is_active' => true,
                    'is_system' => $isSystem,
                ],
            );
        }
    }
}
