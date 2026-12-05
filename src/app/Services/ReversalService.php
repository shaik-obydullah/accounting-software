<?php

namespace App\Services;

use App\Models\JournalEntry;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReversalService
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly PeriodService $periods,
    ) {}

    public function reverse(JournalEntry $original, ?string $date = null): JournalEntry
    {
        if (! $original->isPosted()) {
            throw ValidationException::withMessages([
                'journal' => __('Only posted journals can be reversed.'),
            ]);
        }

        if ($original->reversedBy()->exists()) {
            throw ValidationException::withMessages([
                'journal' => __('This journal has already been reversed.'),
            ]);
        }

        $date ??= $original->date->toDateString();

        $period = $this->periods->resolveForDate($date);
        $this->periods->assertPostable($period);

        return DB::transaction(function () use ($original, $date) {
            $reversal = JournalEntry::create([
                'date' => $date,
                'description' => __('Reversal of journal #:id - :description', [
                    'id' => $original->id,
                    'description' => $original->description,
                ]),
                'reference' => $original->reference,
                'source_type' => $original->source_type,
                'source_id' => $original->source_id,
                'kind' => JournalEntry::KIND_REVERSAL,
                'status' => JournalEntry::STATUS_POSTED,
                'posted_at' => now(),
                'reverses_id' => $original->id,
                'created_by' => auth()->id(),
            ]);

            foreach ($original->lines as $line) {
                $reversal->lines()->create([
                    'account_id' => $line->account_id,
                    'debit' => $line->credit,
                    'credit' => $line->debit,
                    'description' => $line->description,
                    'cost_centre' => $line->cost_centre,
                ]);
            }

            $this->audit->record('journal.reversed', $original, null, [
                'reversal_id' => $reversal->id,
                'date' => $date,
            ]);

            return $reversal;
        }, 3);
    }
}
