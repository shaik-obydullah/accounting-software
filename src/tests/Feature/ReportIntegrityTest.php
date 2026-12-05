<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\User;
use App\Services\ExpenseService;
use App\Services\InvoiceService;
use App\Services\JournalPostingService;
use App\Services\LedgerAccounts;
use App\Services\ReportService;
use App\Support\Roles;
use Database\Seeders\ChartOfAccountsSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class ReportIntegrityTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private string $date;

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->seed(RolePermissionSeeder::class);
        $this->seed(ChartOfAccountsSeeder::class);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->admin = User::factory()->create();
        $this->admin->assignRole(Roles::ADMIN);
        $this->actingAs($this->admin);

        $this->date = now()->toDateString();
    }

    public function test_financial_reports_remain_internally_consistent_after_real_transactions(): void
    {
        $ledger = app(LedgerAccounts::class);

        app(JournalPostingService::class)->post([
            'date' => $this->date,
            'description' => 'Owner introduced capital',
            'lines' => [
                ['account_id' => $ledger->byCode(LedgerAccounts::CASH)->id, 'debit' => '1000.00', 'credit' => '0.00'],
                ['account_id' => $ledger->byCode(LedgerAccounts::CAPITAL)->id, 'debit' => '0.00', 'credit' => '1000.00'],
            ],
        ]);

        app(InvoiceService::class)->create([
            'number' => 'INV-1000',
            'customer_name' => 'Acme Ltd',
            'date' => $this->date,
            'channel' => 'direct',
            'currency' => 'GBP',
            'fx_rate' => 1,
            'lines' => [
                [
                    'description' => 'Consulting',
                    'quantity' => 1,
                    'unit_price' => '200.00',
                    'tax_rate' => '20',
                    'account_id' => $ledger->byCode(LedgerAccounts::SALES)->id,
                ],
            ],
        ], true);

        app(ExpenseService::class)->record([
            'reference' => 'EXP-1000',
            'date' => $this->date,
            'vendor' => 'Office Supplies Ltd',
            'category_account_id' => $ledger->byCode(LedgerAccounts::OPERATING_EXPENSES)->id,
            'payment_account_id' => $ledger->byCode(LedgerAccounts::BANK)->id,
            'net' => '100.00',
            'tax' => '20.00',
            'gross' => '120.00',
            'tax_recoverable' => true,
        ]);

        $reports = app(ReportService::class);

        $debitTotal = '0.00';
        $creditTotal = '0.00';

        foreach ($reports->trialBalance($this->date) as $row) {
            $debitTotal = bcadd($debitTotal, $row['debit'], 2);
            $creditTotal = bcadd($creditTotal, $row['credit'], 2);
        }

        $this->assertSame('1360.00', $debitTotal);
        $this->assertSame($debitTotal, $creditTotal);

        $income = $reports->incomeStatement($this->date, $this->date);
        $this->assertSame('200.00', $income[Account::GROUP_REVENUE]['total']);
        $this->assertSame('100.00', $income[Account::GROUP_OPERATING_EXPENSES]['total']);
        $this->assertSame('100.00', $reports->netProfit($this->date, $this->date));

        $sheet = $reports->balanceSheet($this->date);
        $this->assertSame('1140.00', $sheet['totals']['assets']);
        $this->assertSame('40.00', $sheet['totals']['liabilities']);
        $this->assertSame('1100.00', $sheet['totals']['equity']);
        $this->assertSame($sheet['totals']['assets'], $sheet['totals']['liabilities_equity']);

        $vat = $reports->vatSummary($this->date, $this->date);
        $this->assertSame('40.00', $vat['output_vat']);
        $this->assertSame('20.00', $vat['input_vat']);
        $this->assertSame('20.00', $vat['net']);
        $this->assertSame('200.00', $vat['sales']);
        $this->assertSame('100.00', $vat['purchases']);

        $cashFlow = $reports->cashFlow($this->date, $this->date);
        $this->assertSame('0.00', $cashFlow['opening']);
        $this->assertSame('880.00', $cashFlow['closing']);
        $this->assertSame('880.00', $cashFlow['movement']);
        $this->assertSame('1000.00', $cashFlow['financing']);
        $this->assertSame('-120.00', $cashFlow['operating']);
    }

    public function test_report_pages_render_for_an_authorised_user(): void
    {
        $this->get(route('reports.trial-balance'))->assertOk()->assertSee('Trial Balance');
        $this->get(route('reports.income-statement'))->assertOk()->assertSee('Income Statement');
        $this->get(route('reports.balance-sheet'))->assertOk()->assertSee('Balance Sheet');
        $this->get(route('reports.cash-flow'))->assertOk()->assertSee('Cash Flow');
        $this->get(route('reports.vat'))->assertOk()->assertSee('VAT');
    }
}
