<?php

namespace App\Services;

use App\Models\JournalEntry;
use App\Models\Period;
use Carbon\CarbonInterface;
use Illuminate\Validation\ValidationException;

class PeriodService
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function resolveForDate(CarbonInterface|string $date): Period
    {
        return Period::forDate($date);
    }

    public function assertPostable(Period $period): void
    {
        if (! $period->isOpen()) {
            throw ValidationException::withMessages([
                'date' => __('The accounting period :period is :status and cannot accept postings.', [
                    'period' => $period->label(),
                    'status' => str_replace('_', ' ', $period->status),
                ]),
            ]);
        }
    }

    public function close(Period $period): Period
    {
        if (! $period->isOpen()) {
            throw ValidationException::withMessages([
                'period' => __('Only open periods can be closed.'),
            ]);
        }

        $drafts = JournalEntry::query()
            ->draft()
            ->forPeriod($period)
            ->count();

        if ($drafts > 0) {
            throw ValidationException::withMessages([
                'period' => __('There are :count draft journals in this period. Post or delete them first.', [
                    'count' => $drafts,
                ]),
            ]);
        }

        $this->assertPeriodBalanced($period);

        $period->update([
            'status' => Period::STATUS_CLOSED,
            'closed_at' => now(),
            'closed_by' => auth()->id(),
        ]);

        $this->audit->record('period.closed', $period, null, [
            'start' => $period->start->toDateString(),
            'end' => $period->end->toDateString(),
        ]);

        return $period;
    }

    public function reopen(Period $period): Period
    {
        if ($period->status !== Period::STATUS_CLOSED) {
            throw ValidationException::withMessages([
                'period' => __('Only closed periods can be reopened.'),
            ]);
        }

        $period->update([
            'status' => Period::STATUS_OPEN,
            'closed_at' => null,
            'closed_by' => null,
        ]);

        $this->audit->record('period.reopened', $period, null, [
            'start' => $period->start->toDateString(),
            'end' => $period->end->toDateString(),
        ]);

        return $period;
    }

    private function assertPeriodBalanced(Period $period): void
    {
        $totals = JournalEntry::query()
            ->posted()
            ->forPeriod($period)
            ->join('journal_lines', 'journal_lines.journal_entry_id', '=', 'journal_entries.id')
            ->selectRaw('COALESCE(SUM(journal_lines.debit), 0) as debits, COALESCE(SUM(journal_lines.credit), 0) as credits')
            ->first();

        if (bccomp((string) $totals->debits, (string) $totals->credits, 2) !== 0) {
            throw ValidationException::withMessages([
                'period' => __('The trial balance for this period does not balance.'),
            ]);
        }
    }
}
