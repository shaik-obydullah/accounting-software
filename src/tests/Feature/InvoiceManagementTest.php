<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Invoice;
use App\Models\JournalEntry;
use App\Models\User;
use App\Services\InvoiceService;
use App\Services\LedgerAccounts;
use App\Support\Roles;
use Database\Seeders\ChartOfAccountsSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class InvoiceManagementTest extends TestCase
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

    public function test_posted_invoice_creates_receivable_sales_and_output_vat_lines(): void
    {
        $ledger = app(LedgerAccounts::class);

        $invoice = app(InvoiceService::class)->create($this->payload($ledger->byCode(LedgerAccounts::SALES)), true);

        $this->assertSame(Invoice::STATUS_POSTED, $invoice->status);
        $this->assertSame('200.00', $invoice->net);
        $this->assertSame('40.00', $invoice->tax);
        $this->assertSame('240.00', $invoice->gross);

        $journal = $invoice->journalEntry()->firstOrFail();

        $this->assertSame(JournalEntry::STATUS_POSTED, $journal->status);
        $this->assertSame($invoice->getMorphClass(), $journal->source_type);
        $this->assertSame($invoice->id, $journal->source_id);

        $journal->load('lines');

        $this->assertLine($journal, $ledger->byCode(LedgerAccounts::RECEIVABLE)->id, '240.00', '0.00');
        $this->assertLine($journal, $ledger->byCode(LedgerAccounts::SALES)->id, '0.00', '200.00');
        $this->assertLine($journal, $ledger->byCode(LedgerAccounts::OUTPUT_VAT)->id, '0.00', '40.00');
        $this->assertDatabaseHas('audit_events', ['action' => 'invoice.posted']);
    }

    public function test_foreign_currency_invoice_posts_functional_amounts_using_the_fx_rate(): void
    {
        $ledger = app(LedgerAccounts::class);
        $sales = $ledger->byCode(LedgerAccounts::SALES);

        $payload = $this->payload($sales, [
            'currency' => 'EUR',
            'fx_rate' => '1.25',
            'lines' => [
                [
                    'description' => 'Consulting',
                    'quantity' => 1,
                    'unit_price' => '100.00',
                    'tax_rate' => '20',
                    'account_id' => $sales->id,
                ],
            ],
        ]);

        $invoice = app(InvoiceService::class)->create($payload, true);
        $journal = $invoice->journalEntry()->firstOrFail();
        $journal->load('lines');

        $this->assertSame('EUR', $invoice->currency);
        $this->assertSame('100.00', $invoice->net);
        $this->assertSame('20.00', $invoice->tax);

        $this->assertLine($journal, $ledger->byCode(LedgerAccounts::RECEIVABLE)->id, '150.00', '0.00');
        $this->assertLine($journal, $ledger->byCode(LedgerAccounts::SALES)->id, '0.00', '125.00');
        $this->assertLine($journal, $ledger->byCode(LedgerAccounts::OUTPUT_VAT)->id, '0.00', '25.00');
    }

    public function test_duplicate_external_id_within_a_channel_is_rejected(): void
    {
        $ledger = app(LedgerAccounts::class);
        $sales = $ledger->byCode(LedgerAccounts::SALES);

        $first = $this->payload($sales, [
            'number' => 'INV-0001',
            'channel' => 'marketplace',
            'external_id' => 'MARKET-123',
            'action' => 'draft',
        ]);

        $this->post(route('invoices.store'), $first)
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $second = $this->payload($sales, [
            'number' => 'INV-0002',
            'channel' => 'marketplace',
            'external_id' => 'MARKET-123',
            'action' => 'draft',
        ]);

        $this->post(route('invoices.store'), $second)
            ->assertSessionHasErrors('external_id');

        $this->assertSame(1, Invoice::query()->count());
    }

    public function test_voiding_a_posted_invoice_reverses_its_journal(): void
    {
        $ledger = app(LedgerAccounts::class);
        $invoice = app(InvoiceService::class)->create($this->payload($ledger->byCode(LedgerAccounts::SALES)), true);

        $originalJournalId = $invoice->journal_entry_id;

        app(InvoiceService::class)->void($invoice);
        $invoice->refresh();

        $this->assertSame(Invoice::STATUS_VOID, $invoice->status);

        $reversal = JournalEntry::query()
            ->where('kind', JournalEntry::KIND_REVERSAL)
            ->where('reverses_id', $originalJournalId)
            ->firstOrFail();

        $this->assertSame($invoice->getMorphClass(), $reversal->source_type);
        $this->assertSame('0.00', $this->accountNet($ledger->byCode(LedgerAccounts::RECEIVABLE)));
        $this->assertSame('0.00', $this->accountNet($ledger->byCode(LedgerAccounts::SALES)));
        $this->assertSame('0.00', $this->accountNet($ledger->byCode(LedgerAccounts::OUTPUT_VAT)));
        $this->assertDatabaseHas('audit_events', ['action' => 'invoice.voided']);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(Account $salesAccount, array $overrides = []): array
    {
        return array_merge([
            'number' => 'INV-0001',
            'customer_name' => 'Acme Ltd',
            'customer_email' => 'accounts@acme.test',
            'date' => now()->toDateString(),
            'due_date' => now()->addDays(14)->toDateString(),
            'channel' => 'direct',
            'currency' => 'GBP',
            'fx_rate' => 1,
            'external_id' => 'EXT-0001',
            'notes' => 'Test invoice',
            'action' => 'post',
            'lines' => [
                [
                    'description' => 'Consulting',
                    'quantity' => 2,
                    'unit_price' => '100.00',
                    'tax_rate' => '20',
                    'account_id' => $salesAccount->id,
                ],
            ],
        ], $overrides);
    }

    private function assertLine(JournalEntry $journal, int $accountId, string $debit, string $credit): void
    {
        $line = $journal->lines->firstWhere('account_id', $accountId);

        $this->assertNotNull($line, "No journal line found for account {$accountId}.");
        $this->assertSame($debit, (string) $line->debit);
        $this->assertSame($credit, (string) $line->credit);
    }

    private function accountNet(Account $account): string
    {
        $debits = number_format((float) $account->journalLines()->sum('debit'), 2, '.', '');
        $credits = number_format((float) $account->journalLines()->sum('credit'), 2, '.', '');

        return bcsub($debits, $credits, 2);
    }
}
