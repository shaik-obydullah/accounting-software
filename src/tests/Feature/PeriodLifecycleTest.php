<?php

namespace Tests\Feature;

use App\Models\JournalEntry;
use App\Models\Period;
use App\Models\User;
use App\Services\JournalPostingService;
use App\Services\LedgerAccounts;
use App\Services\PeriodService;
use App\Support\Roles;
use Database\Seeders\ChartOfAccountsSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class PeriodLifecycleTest extends TestCase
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

    public function test_period_can_be_closed_and_reopened_to_control_posting(): void
    {
        $periods = app(PeriodService::class);
        $period = $periods->resolveForDate(now());

        $periods->close($period);
        $period->refresh();

        $this->assertSame(Period::STATUS_CLOSED, $period->status);
        $this->assertNotNull($period->closed_at);

        $periods->reopen($period);
        $period->refresh();

        $this->assertSame(Period::STATUS_OPEN, $period->status);
        $this->assertNull($period->closed_at);

        $ledger = app(LedgerAccounts::class);

        $journal = app(JournalPostingService::class)->post([
            'date' => now()->toDateString(),
            'description' => 'Post-reopen journal',
            'lines' => [
                ['account_id' => $ledger->byCode(LedgerAccounts::CASH)->id, 'debit' => '10.00', 'credit' => '0.00'],
                ['account_id' => $ledger->byCode(LedgerAccounts::CAPITAL)->id, 'debit' => '0.00', 'credit' => '10.00'],
            ],
        ]);

        $this->assertSame(JournalEntry::STATUS_POSTED, $journal->status);
        $this->assertDatabaseHas('audit_events', ['action' => 'period.closed']);
        $this->assertDatabaseHas('audit_events', ['action' => 'period.reopened']);
    }

    public function test_period_with_draft_journals_cannot_be_closed(): void
    {
        JournalEntry::create([
            'date' => now()->toDateString(),
            'description' => 'Unfinished accrual',
            'kind' => JournalEntry::KIND_POSTING,
            'status' => JournalEntry::STATUS_DRAFT,
            'created_by' => $this->admin->id,
        ]);

        $period = app(PeriodService::class)->resolveForDate(now());

        $this->expectException(ValidationException::class);

        app(PeriodService::class)->close($period);
    }
}
