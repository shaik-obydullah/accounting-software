<?php

namespace App\Actions;

use App\Models\CashbookTransaction;
use App\Models\JournalEntry;
use Illuminate\Support\Facades\DB;

final class VoidCashbookTransaction
{
    /**
     * Void a cashbook record by posting a reversing journal in the same transaction.
     */
    public function handle(CashbookTransaction $transaction): CashbookTransaction
    {
        return DB::transaction(function () use ($transaction) {
            $transaction = CashbookTransaction::whereKey($transaction->id)->lockForUpdate()->firstOrFail();

            if ($transaction->voided_at !== null) {
                return $transaction;
            }

            $posting = $transaction->journalEntries()
                ->where('kind', JournalEntry::KIND_POSTING)
                ->firstOrFail();

            $reversal = JournalEntry::create([
                'date' => now()->toDateString(),
                'description' => 'Void of '.$transaction->number.': '.$transaction->description,
                'source_type' => $transaction->getMorphClass(),
                'source_id' => $transaction->id,
                'kind' => JournalEntry::KIND_REVERSAL,
                'created_by' => auth()->id(),
            ]);

            foreach ($posting->lines as $line) {
                $reversal->lines()->create([
                    'account_id' => $line->account_id,
                    'debit' => $line->credit,
                    'credit' => $line->debit,
                    'description' => 'Reversal of '.$transaction->number,
                ]);
            }

            $transaction->update(['voided_at' => now()]);

            return $transaction;
        }, 3);
    }
}
