<?php

namespace Tests\Feature;

use App\Models\BankAccount;
use App\Models\BankStatementLine;
use App\Models\BankTransaction;
use App\Models\User;
use App\Services\BankService;
use App\Services\LedgerAccounts;
use App\Support\Roles;
use Database\Seeders\BankAccountSeeder;
use Database\Seeders\ChartOfAccountsSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class BankReconciliationTest extends TestCase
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

    public function test_importing_the_same_statement_twice_counts_the_second_row_as_a_duplicate(): void
    {
        $bank = $this->bankAccount();
        $csv = implode("\n", [
            'date,description,amount,reference',
            now()->toDateString().',Customer payment,250.00,REF-1',
        ]);

        $first = app(BankService::class)->importCsv($bank, $csv);
        $second = app(BankService::class)->importCsv($bank, $csv);

        $this->assertSame(['imported' => 1, 'duplicates' => 0, 'errors' => []], $first);
        $this->assertSame(['imported' => 0, 'duplicates' => 1, 'errors' => []], $second);
        $this->assertSame(1, BankStatementLine::query()->count());
    }

    public function test_auto_match_reconciles_a_statement_line_with_its_book_transaction(): void
    {
        $bank = $this->bankAccount();
        $ledger = app(LedgerAccounts::class);

        $transaction = app(BankService::class)->record([
            'bank_account_id' => $bank->id,
            'date' => now()->toDateString(),
            'direction' => BankTransaction::DIRECTION_RECEIPT,
            'amount' => '250.00',
            'contra_account_id' => $ledger->byCode(LedgerAccounts::SALES)->id,
            'reference' => 'REF-1',
            'description' => 'Customer payment',
        ]);

        $csv = implode("\n", [
            'date,description,amount,reference',
            now()->toDateString().',Customer payment,250.00,REF-1',
        ]);

        app(BankService::class)->importCsv($bank, $csv);
        $matched = app(BankService::class)->autoMatch($bank);

        $this->assertSame(1, $matched);

        $line = BankStatementLine::query()->firstOrFail();
        $this->assertTrue($line->reconciled);
        $this->assertSame($transaction->id, $line->matched_transaction_id);
        $this->assertTrue($transaction->fresh()->reconciled);

        $summary = app(BankService::class)->summary($bank);
        $this->assertSame('250.00', $summary['book_balance']);
        $this->assertSame('250.00', $summary['statement_balance']);
        $this->assertSame(1, $summary['matched_lines']);
        $this->assertSame(0, $summary['unmatched_lines']);
    }

    public function test_statement_line_with_the_wrong_amount_cannot_be_matched(): void
    {
        $bank = $this->bankAccount();
        $ledger = app(LedgerAccounts::class);

        $transaction = app(BankService::class)->record([
            'bank_account_id' => $bank->id,
            'date' => now()->toDateString(),
            'direction' => BankTransaction::DIRECTION_RECEIPT,
            'amount' => '250.00',
            'contra_account_id' => $ledger->byCode(LedgerAccounts::SALES)->id,
            'description' => 'Customer payment',
        ]);

        $csv = implode("\n", [
            'date,description,amount,reference',
            now()->toDateString().',Customer payment,-250.00,REF-1',
        ]);

        app(BankService::class)->importCsv($bank, $csv);
        $line = BankStatementLine::query()->firstOrFail();

        $this->expectException(ValidationException::class);

        app(BankService::class)->match($line, $transaction);
    }

    private function bankAccount(): BankAccount
    {
        $ledger = app(LedgerAccounts::class);

        return BankAccount::query()
            ->where('account_id', $ledger->byCode(LedgerAccounts::BANK)->id)
            ->firstOrFail();
    }
}
