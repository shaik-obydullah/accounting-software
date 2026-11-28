<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\CashbookTransaction;
use App\Models\JournalEntry;
use App\Models\Setting;
use App\Models\User;
use App\Support\CashbookBalance;
use App\Support\LedgerBalance;
use App\Support\Permissions;
use App\Support\Roles;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class CashbookManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->seed(RolePermissionSeeder::class);
        Setting::flushCache();
    }

    protected function tearDown(): void
    {
        Setting::flushCache();

        parent::tearDown();
    }

    public function test_authorized_user_can_view_cashbook(): void
    {
        $user = $this->authorizedUser();
        $this->account('1000', Account::TYPE_ASSET, 'Cash');

        $this->actingAs($user)
            ->get(route('cashbook.index'))
            ->assertOk()
            ->assertSee('Cash Book')
            ->assertSee('Cash Book Balance')
            ->assertSee('General Ledger Balance');
    }

    public function test_user_without_cashbook_permission_cannot_view_cashbook(): void
    {
        $user = User::factory()->create();
        $user->assignRole(Roles::VIEWER);

        $this->actingAs($user)
            ->get(route('cashbook.index'))
            ->assertForbidden();
    }

    public function test_cash_receipt_debits_cash_and_credits_the_source_account(): void
    {
        $user = $this->authorizedUser();
        $cash = $this->account('1000', Account::TYPE_ASSET, 'Cash');
        $income = $this->account('4000', Account::TYPE_INCOME, 'Sales Revenue');

        $this->actingAs($user)
            ->post(route('cashbook.store'), $this->payload($cash, $income, [
                'direction' => CashbookTransaction::DIRECTION_RECEIPT,
                'amount' => '250.00',
            ]))
            ->assertRedirect(route('cashbook.index', ['cash_account_id' => $cash->id]))
            ->assertSessionHas('status', 'cashbook-transaction-created');

        $transaction = CashbookTransaction::firstOrFail();
        $journal = JournalEntry::firstOrFail();

        $this->assertSame(JournalEntry::KIND_POSTING, $journal->kind);
        $this->assertSame($transaction->id, $journal->source_id);
        $this->assertSame($transaction->getMorphClass(), $journal->source_type);
        $this->assertDatabaseHas('journal_lines', [
            'journal_entry_id' => $journal->id,
            'account_id' => $cash->id,
            'debit' => 250.00,
            'credit' => 0,
        ]);
        $this->assertDatabaseHas('journal_lines', [
            'journal_entry_id' => $journal->id,
            'account_id' => $income->id,
            'debit' => 0,
            'credit' => 250.00,
        ]);
        $this->assertSame('250.00', CashbookBalance::for($cash));
        $this->assertSame('250.00', LedgerBalance::for($cash));
        $this->assertSame('250.00', LedgerBalance::for($income));
    }

    public function test_cash_payment_debits_the_destination_account_and_credits_cash(): void
    {
        $user = $this->authorizedUser();
        $cash = $this->account('1000', Account::TYPE_ASSET, 'Cash');
        $expense = $this->account('5000', Account::TYPE_EXPENSE, 'Operating Expenses');

        $this->actingAs($user)
            ->post(route('cashbook.store'), $this->payload($cash, $expense, [
                'direction' => CashbookTransaction::DIRECTION_PAYMENT,
                'amount' => '90.25',
            ]))
            ->assertRedirect();

        $journal = JournalEntry::firstOrFail();

        $this->assertDatabaseHas('journal_lines', [
            'journal_entry_id' => $journal->id,
            'account_id' => $expense->id,
            'debit' => 90.25,
            'credit' => 0,
        ]);
        $this->assertDatabaseHas('journal_lines', [
            'journal_entry_id' => $journal->id,
            'account_id' => $cash->id,
            'debit' => 0,
            'credit' => 90.25,
        ]);
        $this->assertSame('-90.25', CashbookBalance::for($cash));
        $this->assertSame('-90.25', LedgerBalance::for($cash));
        $this->assertSame('90.25', LedgerBalance::for($expense));
    }

    public function test_cashbook_balance_equals_general_ledger_balance_after_mixed_entries(): void
    {
        $user = $this->authorizedUser();
        $cash = $this->account('1000', Account::TYPE_ASSET, 'Cash');
        $income = $this->account('4000', Account::TYPE_INCOME, 'Sales Revenue');
        $expense = $this->account('5000', Account::TYPE_EXPENSE, 'Operating Expenses');
        $payable = $this->account('2000', Account::TYPE_LIABILITY, 'Accounts Payable');

        $this->record($user, $cash, $income, [
            'number' => 'CR-0001',
            'amount' => '500.00',
        ]);
        $this->record($user, $cash, $expense, [
            'number' => 'CP-0001',
            'direction' => CashbookTransaction::DIRECTION_PAYMENT,
            'amount' => '125.50',
        ]);
        $this->record($user, $cash, $payable, [
            'number' => 'CP-0002',
            'direction' => CashbookTransaction::DIRECTION_PAYMENT,
            'amount' => '74.50',
        ]);
        $this->record($user, $cash, $income, [
            'number' => 'CR-0002',
            'amount' => '20.10',
        ]);

        $this->assertSame('320.10', CashbookBalance::for($cash));
        $this->assertSame(CashbookBalance::for($cash), LedgerBalance::for($cash));
        $this->assertSame('-74.50', LedgerBalance::for($payable));
    }

    public function test_index_shows_balances_for_the_selected_cash_account_only(): void
    {
        $user = $this->authorizedUser();
        $cash = $this->account('1000', Account::TYPE_ASSET, 'Cash');
        $pettyCash = $this->account('1010', Account::TYPE_ASSET, 'Petty Cash');
        $income = $this->account('4000', Account::TYPE_INCOME, 'Sales Revenue');

        $this->record($user, $cash, $income, [
            'number' => 'CR-CASH',
            'amount' => '400.00',
        ]);
        $this->record($user, $pettyCash, $income, [
            'number' => 'CR-PETTY',
            'amount' => '75.00',
        ]);

        $this->actingAs($user)
            ->get(route('cashbook.index', ['cash_account_id' => $pettyCash->id]))
            ->assertOk()
            ->assertSee('CR-PETTY')
            ->assertDontSee('CR-CASH')
            ->assertSee('75.00')
            ->assertSee('Balances match.');

        $this->assertSame('75.00', CashbookBalance::for($pettyCash));
        $this->assertSame('400.00', CashbookBalance::for($cash));
    }

    public function test_cashbook_dates_use_the_configured_date_format(): void
    {
        $user = $this->authorizedUser();
        $cash = $this->account('1000', Account::TYPE_ASSET, 'Cash');
        $income = $this->account('4000', Account::TYPE_INCOME, 'Sales Revenue');

        $this->record($user, $cash, $income, [
            'number' => 'CR-DATE',
            'date' => '2026-11-28',
        ]);

        Setting::set('date_time_format', 'd/m/Y h:i A');

        $this->actingAs($user)
            ->get(route('cashbook.index', ['cash_account_id' => $cash->id]))
            ->assertOk()
            ->assertSee('28/11/2026');
    }

    public function test_source_record_and_journal_roll_back_together_on_failure(): void
    {
        $user = $this->authorizedUser();
        $cash = $this->account('1000', Account::TYPE_ASSET, 'Cash');
        $income = $this->account('4000', Account::TYPE_INCOME, 'Sales Revenue');

        DB::listen(function ($query) {
            $sql = strtolower($query->sql);

            if (str_contains($sql, 'insert') && str_contains($sql, 'journal_entries')) {
                throw new RuntimeException('Simulated posting failure.');
            }
        });

        $this->actingAs($user)
            ->post(route('cashbook.store'), $this->payload($cash, $income, ['number' => 'CR-FAIL']))
            ->assertStatus(500);

        $this->assertDatabaseMissing('cashbook_transactions', ['number' => 'CR-FAIL']);
        $this->assertDatabaseCount('journal_entries', 0);
        $this->assertDatabaseCount('journal_lines', 0);
    }

    public function test_invalid_counter_accounts_are_rejected(): void
    {
        $user = $this->authorizedUser();
        $cash = $this->account('1000', Account::TYPE_ASSET, 'Cash');
        $expense = $this->account('5000', Account::TYPE_EXPENSE, 'Operating Expenses');

        $this->actingAs($user)
            ->post(route('cashbook.store'), $this->payload($cash, $cash))
            ->assertSessionHasErrors(['counter_account_id']);

        $this->actingAs($user)
            ->post(route('cashbook.store'), $this->payload($cash, $expense, [
                'direction' => CashbookTransaction::DIRECTION_RECEIPT,
            ]))
            ->assertSessionHasErrors(['counter_account_id']);
    }

    public function test_inactive_cash_account_is_rejected(): void
    {
        $user = $this->authorizedUser();
        $cash = $this->account('1000', Account::TYPE_ASSET, 'Cash');
        $cash->update(['is_active' => false]);
        $income = $this->account('4000', Account::TYPE_INCOME, 'Sales Revenue');

        $this->actingAs($user)
            ->post(route('cashbook.store'), $this->payload($cash, $income))
            ->assertSessionHasErrors(['cash_account_id']);
    }

    public function test_voiding_posts_a_reversing_journal_and_keeps_balances_equal(): void
    {
        $user = $this->authorizedUser();
        $cash = $this->account('1000', Account::TYPE_ASSET, 'Cash');
        $income = $this->account('4000', Account::TYPE_INCOME, 'Sales Revenue');

        $this->record($user, $cash, $income, ['amount' => '300.00']);
        $transaction = CashbookTransaction::firstOrFail();

        $this->actingAs($user)
            ->delete(route('cashbook.destroy', $transaction))
            ->assertRedirect()
            ->assertSessionHas('status', 'cashbook-transaction-voided');

        $this->assertNotNull($transaction->fresh()->voided_at);
        $this->assertSame(2, JournalEntry::count());

        $reversal = JournalEntry::where('kind', JournalEntry::KIND_REVERSAL)->firstOrFail();
        $this->assertDatabaseHas('journal_lines', [
            'journal_entry_id' => $reversal->id,
            'account_id' => $cash->id,
            'debit' => 0,
            'credit' => 300.00,
        ]);
        $this->assertDatabaseHas('journal_lines', [
            'journal_entry_id' => $reversal->id,
            'account_id' => $income->id,
            'debit' => 300.00,
            'credit' => 0,
        ]);
        $this->assertSame('0.00', CashbookBalance::for($cash));
        $this->assertSame('0.00', LedgerBalance::for($cash));
    }

    public function test_posted_account_is_reported_as_having_posted_activity(): void
    {
        $user = $this->authorizedUser();
        $cash = $this->account('1000', Account::TYPE_ASSET, 'Cash');
        $income = $this->account('4000', Account::TYPE_INCOME, 'Sales Revenue');

        $this->assertFalse($cash->hasPostedActivity());

        $this->record($user, $cash, $income);

        $this->assertTrue($cash->fresh()->hasPostedActivity());
        $this->assertTrue($income->fresh()->hasPostedActivity());
    }

    private function authorizedUser(): User
    {
        $user = User::factory()->create();
        $user->givePermissionTo([
            Permissions::VIEW_CASHBOOK,
            Permissions::CREATE_CASHBOOK_TRANSACTIONS,
            Permissions::VOID_CASHBOOK_TRANSACTIONS,
        ]);

        return $user;
    }

    private function account(string $code, string $type, string $name): Account
    {
        return Account::create([
            'code' => $code,
            'name' => $name,
            'type' => $type,
            'normal_balance' => Account::normalBalanceForType($type),
            'financial_statement_classification' => Account::classificationForType($type),
            'is_active' => true,
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(Account $cash, Account $counter, array $overrides = []): array
    {
        return array_merge([
            'date' => '2026-11-28',
            'number' => 'CB-'.(CashbookTransaction::count() + 1),
            'direction' => CashbookTransaction::DIRECTION_RECEIPT,
            'cash_account_id' => $cash->id,
            'counter_account_id' => $counter->id,
            'amount' => '100.00',
            'description' => 'Test cash transaction',
        ], $overrides);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function record(User $user, Account $cash, Account $counter, array $overrides = []): void
    {
        $this->actingAs($user)
            ->post(route('cashbook.store'), $this->payload($cash, $counter, $overrides))
            ->assertRedirect();
    }
}
