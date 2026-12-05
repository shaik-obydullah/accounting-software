<?php

namespace Tests\Feature;

use App\Models\JournalEntry;
use App\Models\User;
use App\Services\ExpenseService;
use App\Services\LedgerAccounts;
use App\Support\Roles;
use Database\Seeders\ChartOfAccountsSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class ExpenseManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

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
    }

    public function test_recoverable_vat_expense_posts_expense_input_vat_and_payment_lines(): void
    {
        $ledger = app(LedgerAccounts::class);
        $category = $ledger->byCode(LedgerAccounts::OPERATING_EXPENSES);
        $payment = $ledger->byCode(LedgerAccounts::BANK);

        $expense = app(ExpenseService::class)->record([
            'reference' => 'EXP-0001',
            'date' => now()->toDateString(),
            'vendor' => 'Office Supplies Ltd',
            'category_account_id' => $category->id,
            'payment_account_id' => $payment->id,
            'net' => '100.00',
            'tax' => '20.00',
            'gross' => '120.00',
            'tax_recoverable' => true,
            'description' => 'Printer paper',
        ]);

        $journal = JournalEntry::query()->findOrFail($expense->journal_entry_id);
        $journal->load('lines');

        $this->assertSame(JournalEntry::STATUS_POSTED, $journal->status);
        $this->assertSame($expense->getMorphClass(), $journal->source_type);
        $this->assertSame(3, $journal->lines->count());

        $this->assertLine($journal, $category->id, '100.00', '0.00');
        $this->assertLine($journal, $ledger->inputVat()->id, '20.00', '0.00');
        $this->assertLine($journal, $payment->id, '0.00', '120.00');
        $this->assertDatabaseHas('audit_events', ['action' => 'expense.recorded']);
    }

    public function test_non_recoverable_vat_is_included_in_the_expense_cost(): void
    {
        $ledger = app(LedgerAccounts::class);
        $category = $ledger->byCode(LedgerAccounts::OPERATING_EXPENSES);
        $payment = $ledger->byCode(LedgerAccounts::BANK);

        $expense = app(ExpenseService::class)->record([
            'reference' => 'EXP-0002',
            'date' => now()->toDateString(),
            'vendor' => 'Local Garage',
            'category_account_id' => $category->id,
            'payment_account_id' => $payment->id,
            'net' => '100.00',
            'tax' => '20.00',
            'gross' => '120.00',
            'tax_recoverable' => false,
            'description' => 'Fuel',
        ]);

        $journal = JournalEntry::query()->findOrFail($expense->journal_entry_id);
        $journal->load('lines');

        $this->assertFalse($expense->tax_recoverable);
        $this->assertSame(2, $journal->lines->count());
        $this->assertLine($journal, $category->id, '120.00', '0.00');
        $this->assertLine($journal, $payment->id, '0.00', '120.00');
        $this->assertFalse($journal->lines->contains('account_id', $ledger->inputVat()->id));
    }

    private function assertLine(JournalEntry $journal, int $accountId, string $debit, string $credit): void
    {
        $line = $journal->lines->firstWhere('account_id', $accountId);

        $this->assertNotNull($line, "No journal line found for account {$accountId}.");
        $this->assertSame($debit, (string) $line->debit);
        $this->assertSame($credit, (string) $line->credit);
    }
}
