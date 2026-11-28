<?php

namespace App\Actions;

use App\Models\CashbookTransaction;
use App\Models\JournalEntry;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class RecordCashbookTransaction
{
    /**
     * Save the cashbook source record and its balanced journal atomically.
     *
     * @param  array<string, mixed>  $data
     */
    public function handle(array $data): CashbookTransaction
    {
        $amount = number_format((float) $data['amount'], 2, '.', '');

        if (bccomp($amount, '0.00', 2) <= 0) {
            throw new InvalidArgumentException('Cashbook amount must be greater than zero.');
        }

        return DB::transaction(function () use ($data, $amount) {
            $transaction = CashbookTransaction::create([
                'date' => $data['date'],
                'number' => $data['number'],
                'direction' => $data['direction'],
                'cash_account_id' => $data['cash_account_id'],
                'counter_account_id' => $data['counter_account_id'],
                'amount' => $amount,
                'description' => $data['description'],
                'created_by' => auth()->id(),
            ]);

            [$debitAccountId, $creditAccountId] = $transaction->direction === CashbookTransaction::DIRECTION_RECEIPT
                ? [$transaction->cash_account_id, $transaction->counter_account_id]
                : [$transaction->counter_account_id, $transaction->cash_account_id];

            $journal = JournalEntry::create([
                'date' => $transaction->date->toDateString(),
                'description' => $transaction->description,
                'source_type' => $transaction->getMorphClass(),
                'source_id' => $transaction->id,
                'kind' => JournalEntry::KIND_POSTING,
                'created_by' => auth()->id(),
            ]);

            $journal->lines()->createMany([
                [
                    'account_id' => $debitAccountId,
                    'debit' => $amount,
                    'credit' => '0.00',
                    'description' => $transaction->number,
                ],
                [
                    'account_id' => $creditAccountId,
                    'debit' => '0.00',
                    'credit' => $amount,
                    'description' => $transaction->number,
                ],
            ]);

            return $transaction;
        }, 3);
    }
}
