<?php

namespace App\Services;

use App\Models\BankAccount;
use App\Models\BankStatementLine;
use App\Models\BankTransaction;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BankService
{
    public function __construct(
        private readonly JournalPostingService $posting,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function record(array $data): BankTransaction
    {
        return DB::transaction(function () use ($data) {
            $bankAccount = BankAccount::query()->findOrFail($data['bank_account_id']);
            $amount = number_format((float) $data['amount'], 2, '.', '');

            if (bccomp($amount, '0.00', 2) !== 1) {
                throw ValidationException::withMessages([
                    'amount' => __('The amount must be greater than zero.'),
                ]);
            }

            $transaction = BankTransaction::create([
                'bank_account_id' => $bankAccount->id,
                'date' => $data['date'],
                'direction' => $data['direction'],
                'amount' => $amount,
                'contra_account_id' => $data['contra_account_id'],
                'reference' => $data['reference'] ?? null,
                'description' => $data['description'],
                'created_by' => auth()->id(),
            ]);

            $isReceipt = $transaction->direction === BankTransaction::DIRECTION_RECEIPT;

            $lines = [
                [
                    'account_id' => $isReceipt ? $bankAccount->account_id : $transaction->contra_account_id,
                    'debit' => $amount,
                    'credit' => '0.00',
                    'description' => $transaction->description,
                ],
                [
                    'account_id' => $isReceipt ? $transaction->contra_account_id : $bankAccount->account_id,
                    'debit' => '0.00',
                    'credit' => $amount,
                    'description' => $transaction->description,
                ],
            ];

            $journal = $this->posting->post([
                'date' => $transaction->date->toDateString(),
                'description' => $transaction->description,
                'reference' => $transaction->reference,
                'lines' => $lines,
            ], $transaction);

            $transaction->update(['journal_entry_id' => $journal->id]);

            $this->audit->record('bank.transaction_recorded', $transaction, null, [
                'journal_entry_id' => $journal->id,
                'amount' => $amount,
                'direction' => $transaction->direction,
            ]);

            return $transaction->fresh(['bankAccount', 'contraAccount']);
        }, 3);
    }

    /**
     * Import a CSV bank statement. Expected headers: date, description, amount
     * (signed, or use credit/debit columns) and optional reference.
     *
     * @return array{imported: int, duplicates: int, errors: array<int, string>}
     */
    public function importCsv(BankAccount $bankAccount, string $contents): array
    {
        $handle = fopen('php://temp', 'r+');
        fwrite($handle, $contents);
        rewind($handle);

        $imported = 0;
        $duplicates = 0;
        $errors = [];
        $headers = null;
        $rowNumber = 0;

        DB::transaction(function () use ($handle, $bankAccount, &$imported, &$duplicates, &$errors, &$headers, &$rowNumber) {
            while (($row = fgetcsv($handle)) !== false) {
                $rowNumber++;

                if ($headers === null) {
                    $headers = array_map(fn ($value) => strtolower(trim((string) $value)), $row);

                    continue;
                }

                if (count(array_filter($row, fn ($value) => trim((string) $value) !== '')) === 0) {
                    continue;
                }

                $data = [];

                foreach ($headers as $index => $header) {
                    $data[$header] = trim((string) ($row[$index] ?? ''));
                }

                $date = $this->parseDate($data['date'] ?? $data['transaction date'] ?? '');
                $amount = $this->parseAmount($data);

                if (! $date) {
                    $errors[] = __('Row :row: invalid date.', ['row' => $rowNumber]);

                    continue;
                }

                if ($amount === null) {
                    $errors[] = __('Row :row: invalid or missing amount.', ['row' => $rowNumber]);

                    continue;
                }

                $description = $data['description'] ?? $data['details'] ?? $data['narrative'] ?? '';
                $reference = $data['reference'] ?? $data['ref'] ?? null;

                $hash = hash('sha256', implode('|', [
                    $bankAccount->id, $date, $amount, $description, (string) $reference,
                ]));

                if (BankStatementLine::query()->where('bank_account_id', $bankAccount->id)->where('hash', $hash)->exists()) {
                    $duplicates++;

                    continue;
                }

                BankStatementLine::create([
                    'bank_account_id' => $bankAccount->id,
                    'date' => $date,
                    'amount' => $amount,
                    'reference' => $reference,
                    'description' => $description,
                    'hash' => $hash,
                    'imported_at' => now(),
                ]);

                $imported++;
            }
        }, 3);

        fclose($handle);

        return ['imported' => $imported, 'duplicates' => $duplicates, 'errors' => $errors];
    }

    public function match(BankStatementLine $line, BankTransaction $transaction): void
    {
        if ((int) $line->bank_account_id !== (int) $transaction->bank_account_id) {
            throw ValidationException::withMessages([
                'match' => __('The statement line and transaction belong to different bank accounts.'),
            ]);
        }

        if (bccomp($line->amount, $transaction->signedAmount(), 2) !== 0) {
            throw ValidationException::withMessages([
                'match' => __('The statement amount does not match the transaction amount.'),
            ]);
        }

        DB::transaction(function () use ($line, $transaction) {
            $line->update([
                'matched_transaction_id' => $transaction->id,
                'reconciled' => true,
            ]);

            $transaction->update(['reconciled' => true]);

            $this->audit->record('bank.reconciled', $line, null, [
                'transaction_id' => $transaction->id,
            ]);
        }, 3);
    }

    public function unmatch(BankStatementLine $line): void
    {
        DB::transaction(function () use ($line) {
            $transaction = $line->matchedTransaction;

            $line->update([
                'matched_transaction_id' => null,
                'reconciled' => false,
            ]);

            $transaction?->update(['reconciled' => false]);

            $this->audit->record('bank.unreconciled', $line, null, [
                'transaction_id' => $transaction?->id,
            ]);
        }, 3);
    }

    public function autoMatch(BankAccount $bankAccount): int
    {
        $matched = 0;

        $lines = BankStatementLine::query()
            ->where('bank_account_id', $bankAccount->id)
            ->where('reconciled', false)
            ->orderBy('date')
            ->get();

        foreach ($lines as $line) {
            $transaction = BankTransaction::query()
                ->where('bank_account_id', $bankAccount->id)
                ->where('reconciled', false)
                ->where('direction', $line->direction())
                ->where('amount', $line->absoluteAmount())
                ->get()
                ->sortBy(fn (BankTransaction $candidate) => abs(
                    $candidate->date->getTimestamp() - $line->date->getTimestamp()
                ))
                ->first();

            if ($transaction) {
                $this->match($line, $transaction);
                $matched++;
            }
        }

        return $matched;
    }

    /**
     * @return array{book_balance: string, statement_balance: string, reconciled_transactions: int, unreconciled_transactions: int, matched_lines: int, unmatched_lines: int}
     */
    public function summary(BankAccount $bankAccount): array
    {
        $transactions = BankTransaction::query()->where('bank_account_id', $bankAccount->id);

        $bookBalance = '0.00';

        foreach ($transactions->clone()->get() as $transaction) {
            $bookBalance = bcadd($bookBalance, $transaction->signedAmount(), 2);
        }

        $statementBalance = (string) (BankStatementLine::query()
            ->where('bank_account_id', $bankAccount->id)
            ->sum('amount'));

        return [
            'book_balance' => $bookBalance,
            'statement_balance' => number_format((float) $statementBalance, 2, '.', ''),
            'reconciled_transactions' => $transactions->clone()->where('reconciled', true)->count(),
            'unreconciled_transactions' => $transactions->clone()->where('reconciled', false)->count(),
            'matched_lines' => BankStatementLine::query()->where('bank_account_id', $bankAccount->id)->where('reconciled', true)->count(),
            'unmatched_lines' => BankStatementLine::query()->where('bank_account_id', $bankAccount->id)->where('reconciled', false)->count(),
        ];
    }

    private function parseDate(string $value): ?string
    {
        $value = trim($value);

        if ($value === '') {
            return null;
        }

        foreach (['Y-m-d', 'd/m/Y', 'm/d/Y', 'd-m-Y', 'Y/m/d'] as $format) {
            $date = \DateTimeImmutable::createFromFormat($format, $value);

            if ($date !== false) {
                return $date->format('Y-m-d');
            }
        }

        try {
            return Carbon::parse($value)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @param  array<string, string>  $data
     */
    private function parseAmount(array $data): ?string
    {
        if (isset($data['amount']) && $data['amount'] !== '') {
            return $this->normaliseAmount($data['amount']);
        }

        $credit = $this->normaliseAmount($data['credit'] ?? $data['money in'] ?? '0');
        $debit = $this->normaliseAmount($data['debit'] ?? $data['money out'] ?? '0');

        if ($credit === null || $debit === null) {
            return null;
        }

        return bcsub($credit, $debit, 2);
    }

    private function normaliseAmount(string $value): ?string
    {
        $value = trim($value);
        $negative = str_starts_with($value, '(') && str_ends_with($value, ')');
        $value = preg_replace('/[^0-9.\-]/', '', str_replace(',', '', $value));

        if ($value === '' || $value === null || ! is_numeric($value)) {
            return null;
        }

        $amount = number_format((float) $value, 2, '.', '');

        return $negative ? bcmul($amount, '-1', 2) : $amount;
    }
}
