<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\JournalEntry;
use App\Models\User;
use App\Services\JournalPostingService;
use App\Services\LedgerAccounts;
use App\Services\PeriodService;
use App\Services\ReversalService;
use App\Support\Roles;
use Database\Seeders\ChartOfAccountsSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class JournalPostingTest extends TestCase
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

    public function test_balanced_journal_posts_and_flows_into_the_trial_balance(): void
    {
        $ledger = app(LedgerAccounts::class);
        $cash = $ledger->byCode(LedgerAccounts::CASH);
        $capital = $ledger->byCode(LedgerAccounts::CAPITAL);

        $journal = app(JournalPostingService::class)->post([
            'date' => now()->toDateString(),
            'description' => 'Owner introduced capital',
            'reference' => 'JRN-001',
            'lines' => [
                ['account_id' => $cash->id, 'debit' => '1000.00', 'credit' => '0.00'],
                ['account_id' => $capital->id, 'debit' => '0.00', 'credit' => '1000.00'],
            ],
        ]);

        $this->assertSame(JournalEntry::STATUS_POSTED, $journal->status);
        $this->assertSame(2, $journal->lines()->count());
        $this->assertDatabaseHas('journal_lines', [
            'journal_entry_id' => $journal->id,
            'account_id' => $cash->id,
            'debit' => '1000.00',
        ]);

        $this->assertSame('1000.00', $this->netFor($cash));
        $this->assertSame('-1000.00', $this->netFor($capital));
    }

    public function test_unbalanced_journal_is_rejected(): void
    {
        $ledger = app(LedgerAccounts::class);

        $this->expectException(ValidationException::class);

        app(JournalPostingService::class)->post([
            'date' => now()->toDateString(),
            'description' => 'Broken journal',
            'lines' => [
                ['account_id' => $ledger->byCode(LedgerAccounts::CASH)->id, 'debit' => '100.00', 'credit' => '0.00'],
                ['account_id' => $ledger->byCode(LedgerAccounts::CAPITAL)->id, 'debit' => '0.00', 'credit' => '90.00'],
            ],
        ]);
    }

    public function test_posting_into_a_closed_period_is_rejected(): void
    {
        $ledger = app(LedgerAccounts::class);
        $period = app(PeriodService::class)->resolveForDate(now()->toDateString());
        app(PeriodService::class)->close($period);

        $this->expectException(ValidationException::class);

        app(JournalPostingService::class)->post([
            'date' => now()->toDateString(),
            'description' => 'Late journal',
            'lines' => [
                ['account_id' => $ledger->byCode(LedgerAccounts::CASH)->id, 'debit' => '10.00', 'credit' => '0.00'],
                ['account_id' => $ledger->byCode(LedgerAccounts::CAPITAL)->id, 'debit' => '0.00', 'credit' => '10.00'],
            ],
        ]);
    }

    public function test_draft_journal_can_be_posted_later(): void
    {
        $ledger = app(LedgerAccounts::class);

        $draft = JournalEntry::create([
            'date' => now()->toDateString(),
            'description' => 'Draft accrual',
            'kind' => JournalEntry::KIND_POSTING,
            'status' => JournalEntry::STATUS_DRAFT,
            'created_by' => $this->admin->id,
        ]);

        $draft->lines()->create([
            'account_id' => $ledger->byCode(LedgerAccounts::OPERATING_EXPENSES)->id,
            'debit' => '25.00',
            'credit' => '0.00',
        ]);
        $draft->lines()->create([
            'account_id' => $ledger->byCode(LedgerAccounts::PAYABLE)->id,
            'debit' => '0.00',
            'credit' => '25.00',
        ]);

        $posted = app(JournalPostingService::class)->postDraft($draft);

        $this->assertSame(JournalEntry::STATUS_POSTED, $posted->status);
        $this->assertNotNull($posted->posted_at);
        $this->assertSame(2, $posted->lines()->count());
    }

    public function test_reversal_mirrors_the_original_and_cannot_be_repeated(): void
    {
        $ledger = app(LedgerAccounts::class);

        $original = app(JournalPostingService::class)->post([
            'date' => now()->toDateString(),
            'description' => 'Bank receipt',
            'lines' => [
                ['account_id' => $ledger->byCode(LedgerAccounts::BANK)->id, 'debit' => '250.00', 'credit' => '0.00'],
                ['account_id' => $ledger->byCode(LedgerAccounts::SALES)->id, 'debit' => '0.00', 'credit' => '250.00'],
            ],
        ]);

        $reversal = app(ReversalService::class)->reverse($original);

        $this->assertSame(JournalEntry::KIND_REVERSAL, $reversal->kind);
        $this->assertSame($original->id, $reversal->reverses_id);
        $this->assertSame('250.00', $reversal->totalDebit());
        $this->assertSame('250.00', $reversal->totalCredit());
        $this->assertSame('0.00', $this->netFor($ledger->byCode(LedgerAccounts::BANK)));
        $this->assertSame('0.00', $this->netFor($ledger->byCode(LedgerAccounts::SALES)));

        $this->expectException(ValidationException::class);
        app(ReversalService::class)->reverse($original);
    }

    private function netFor(Account $account): string
    {
        $debits = (string) $account->journalLines()->sum('debit');
        $credits = (string) $account->journalLines()->sum('credit');

        return bcsub(number_format((float) $debits, 2, '.', ''), number_format((float) $credits, 2, '.', ''), 2);
    }
}
