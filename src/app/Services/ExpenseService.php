<?php

namespace App\Services;

use App\Models\Expense;
use Illuminate\Support\Facades\DB;

class ExpenseService
{
    public function __construct(
        private readonly JournalPostingService $posting,
        private readonly AuditLogger $audit,
        private readonly LedgerAccounts $ledger,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function record(array $data): Expense
    {
        return DB::transaction(function () use ($data) {
            $net = number_format((float) $data['net'], 2, '.', '');
            $tax = number_format((float) ($data['tax'] ?? 0), 2, '.', '');
            $gross = number_format((float) ($data['gross'] ?? bcadd($net, $tax, 2)), 2, '.', '');
            $recoverable = (bool) ($data['tax_recoverable'] ?? true);

            $expense = Expense::create([
                'reference' => $data['reference'],
                'date' => $data['date'],
                'vendor' => $data['vendor'],
                'category_account_id' => $data['category_account_id'],
                'payment_account_id' => $data['payment_account_id'],
                'net' => $net,
                'tax' => $tax,
                'gross' => $gross,
                'tax_recoverable' => $recoverable,
                'description' => $data['description'] ?? null,
                'created_by' => auth()->id(),
            ]);

            $lines = [
                [
                    'account_id' => $expense->category_account_id,
                    'debit' => $recoverable ? $net : $gross,
                    'credit' => '0.00',
                    'description' => $expense->vendor,
                ],
                [
                    'account_id' => $expense->payment_account_id,
                    'debit' => '0.00',
                    'credit' => $gross,
                    'description' => $expense->reference,
                ],
            ];

            if ($recoverable && bccomp($tax, '0.00', 2) === 1) {
                $lines[] = [
                    'account_id' => $this->ledger->inputVat()->id,
                    'debit' => $tax,
                    'credit' => '0.00',
                    'description' => __('Input VAT'),
                ];
            }

            $journal = $this->posting->post([
                'date' => $expense->date->toDateString(),
                'description' => __('Expense :reference - :vendor', [
                    'reference' => $expense->reference,
                    'vendor' => $expense->vendor,
                ]),
                'reference' => $expense->reference,
                'lines' => $lines,
            ], $expense);

            $expense->update(['journal_entry_id' => $journal->id]);

            $this->audit->record('expense.recorded', $expense, null, [
                'journal_entry_id' => $journal->id,
                'gross' => $gross,
                'tax_recoverable' => $recoverable,
            ]);

            return $expense->fresh(['categoryAccount', 'paymentAccount']);
        }, 3);
    }
}
