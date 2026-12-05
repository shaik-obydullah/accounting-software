<?php

namespace Tests\Feature;

use App\Models\BankAccount;
use App\Models\User;
use App\Services\BankService;
use App\Services\ExpenseService;
use App\Services\InvoiceService;
use App\Services\JournalPostingService;
use App\Services\LedgerAccounts;
use App\Support\Roles;
use Database\Seeders\BankAccountSeeder;
use Database\Seeders\ChartOfAccountsSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class ModulePageSmokeTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->seed(RolePermissionSeeder::class);
        $this->seed(ChartOfAccountsSeeder::class);
        $this->seed(BankAccountSeeder::class);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->admin = User::factory()->create();
        $this->admin->assignRole(Roles::ADMIN);
        $this->actingAs($this->admin);
    }

    public function test_all_new_module_pages_render_with_real_records(): void
    {
        $ledger = app(LedgerAccounts::class);
        $sales = $ledger->byCode(LedgerAccounts::SALES);
        $expenseAccount = $ledger->byCode(LedgerAccounts::OPERATING_EXPENSES);
        $bankAccount = $ledger->byCode(LedgerAccounts::BANK);
        $date = now()->toDateString();

        $invoice = app(InvoiceService::class)->create([
            'number' => 'INV-9000',
            'customer_name' => 'Acme Ltd',
            'date' => $date,
            'channel' => 'direct',
            'currency' => 'GBP',
            'fx_rate' => 1,
            'lines' => [[
                'description' => 'Consulting',
                'quantity' => 1,
                'unit_price' => '200.00',
                'tax_rate' => '20',
                'account_id' => $sales->id,
            ]],
        ], true);

        app(ExpenseService::class)->record([
            'reference' => 'EXP-9000',
            'date' => $date,
            'vendor' => 'Office Supplies Ltd',
            'category_account_id' => $expenseAccount->id,
            'payment_account_id' => $bankAccount->id,
            'net' => '100.00',
            'tax' => '20.00',
            'gross' => '120.00',
            'tax_recoverable' => true,
        ]);

        $journal = app(JournalPostingService::class)->post([
            'date' => $date,
            'description' => 'Manual adjustment',
            'reference' => 'JRN-9000',
            'lines' => [
                ['account_id' => $ledger->byCode(LedgerAccounts::CASH)->id, 'debit' => '50.00', 'credit' => '0.00'],
                ['account_id' => $ledger->byCode(LedgerAccounts::CAPITAL)->id, 'debit' => '0.00', 'credit' => '50.00'],
            ],
        ]);

        $bank = BankAccount::query()->where('account_id', $bankAccount->id)->firstOrFail();

        app(BankService::class)->record([
            'bank_account_id' => $bank->id,
            'date' => $date,
            'direction' => 'receipt',
            'amount' => '50.00',
            'contra_account_id' => $sales->id,
            'description' => 'Bank receipt',
        ]);

        $routes = [
            route('invoices.index'),
            route('invoices.create'),
            route('invoices.show', $invoice),
            route('expenses.index'),
            route('expenses.create'),
            route('cashbook.index'),
            route('cashbook.create'),
            route('journal-entries.index'),
            route('journal-entries.create'),
            route('journal-entries.show', $journal),
            route('bank.index'),
            route('bank.show', $bank),
            route('bank.transactions.create', $bank),
            route('reports.index'),
            route('reports.trial-balance'),
            route('reports.income-statement'),
            route('reports.balance-sheet'),
            route('reports.cash-flow'),
            route('reports.general-ledger'),
            route('reports.vat'),
            route('periods.index'),
            route('audit.index'),
        ];

        foreach ($routes as $url) {
            $this->get($url)->assertOk();
        }
    }
}
