<?php

namespace App\Services;

use App\Models\Account;
use App\Models\JournalEntry;
use App\Models\Period;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class JournalPostingService
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly PeriodService $periods,
    ) {}

    /**
     * Post an immutable, balanced journal entry.
     *
     * @param  array{date: string, description: string, reference?: string|null, lines: array<int, array<string, mixed>>}  $data
     */
    public function post(array $data, ?Model $source = null, bool $allowArchivedAccounts = false): JournalEntry
    {
        $lines = $this->normaliseLines($data['lines'] ?? []);

        $this->assertBalanced($lines);

        $period = $this->periods->resolveForDate($data['date']);
        $this->periods->assertPostable($period);

        $this->assertAccountsPostable($lines, $allowArchivedAccounts);

        return DB::transaction(function () use ($data, $lines, $source, $period) {
            $journal = JournalEntry::create([
                'date' => $data['date'],
                'description' => $data['description'],
                'reference' => $data['reference'] ?? null,
                'source_type' => $source?->getMorphClass(),
                'source_id' => $source?->getKey(),
                'kind' => JournalEntry::KIND_POSTING,
                'status' => JournalEntry::STATUS_POSTED,
                'posted_at' => now(),
                'created_by' => auth()->id(),
            ]);

            foreach ($lines as $line) {
                $journal->lines()->create($line);
            }

            $this->audit->record('journal.posted', $journal, null, [
                'date' => $journal->date->toDateString(),
                'description' => $journal->description,
                'period_id' => $period->id,
                'lines' => $lines,
            ]);

            return $journal;
        }, 3);
    }

    public function postDraft(JournalEntry $journal): JournalEntry
    {
        if ($journal->status !== JournalEntry::STATUS_DRAFT) {
            throw ValidationException::withMessages([
                'journal' => __('Only draft journals can be posted.'),
            ]);
        }

        $journal->load('lines');

        $lines = $this->normaliseLines($journal->lines->map(fn ($line) => [
            'account_id' => $line->account_id,
            'debit' => $line->debit,
            'credit' => $line->credit,
            'description' => $line->description,
            'cost_centre' => $line->cost_centre,
        ])->all());

        $this->assertBalanced($lines);
        $period = $this->periods->resolveForDate($journal->date);
        $this->periods->assertPostable($period);
        $this->assertAccountsPostable($lines, false);

        return DB::transaction(function () use ($journal, $lines, $period) {
            $journal->lines()->delete();

            foreach ($lines as $line) {
                $journal->lines()->create($line);
            }

            $journal->update([
                'status' => JournalEntry::STATUS_POSTED,
                'posted_at' => now(),
            ]);

            $this->audit->record('journal.posted', $journal, null, [
                'date' => $journal->date->toDateString(),
                'period_id' => $period->id,
            ]);

            return $journal->fresh('lines');
        }, 3);
    }

    /**
     * @param  array<int, array<string, mixed>>  $lines
     * @return array<int, array<string, mixed>>
     */
    private function normaliseLines(array $lines): array
    {
        if (count($lines) < 2) {
            throw ValidationException::withMessages([
                'lines' => __('A journal needs at least two lines.'),
            ]);
        }

        $normalised = [];

        foreach ($lines as $index => $line) {
            $accountId = (int) ($line['account_id'] ?? 0);
            $debit = $this->money($line['debit'] ?? 0);
            $credit = $this->money($line['credit'] ?? 0);

            if (! Account::query()->whereKey($accountId)->exists()) {
                throw ValidationException::withMessages([
                    "lines.$index.account_id" => __('Select a valid account for every line.'),
                ]);
            }

            if (bccomp($debit, '0.00', 2) < 0 || bccomp($credit, '0.00', 2) < 0) {
                throw ValidationException::withMessages([
                    "lines.$index.debit" => __('Amounts cannot be negative.'),
                ]);
            }

            $hasDebit = bccomp($debit, '0.00', 2) === 1;
            $hasCredit = bccomp($credit, '0.00', 2) === 1;

            if ($hasDebit === $hasCredit) {
                throw ValidationException::withMessages([
                    "lines.$index.debit" => __('Each line must have either a debit or a credit, not both.'),
                ]);
            }

            $normalised[] = [
                'account_id' => $accountId,
                'debit' => $debit,
                'credit' => $credit,
                'description' => $line['description'] ?? null,
                'cost_centre' => $line['cost_centre'] ?? null,
            ];
        }

        return $normalised;
    }

    /**
     * @param  array<int, array<string, mixed>>  $lines
     */
    private function assertBalanced(array $lines): void
    {
        $debits = '0.00';
        $credits = '0.00';

        foreach ($lines as $line) {
            $debits = bcadd($debits, (string) $line['debit'], 2);
            $credits = bcadd($credits, (string) $line['credit'], 2);
        }

        if (bccomp($debits, $credits, 2) !== 0) {
            throw ValidationException::withMessages([
                'lines' => __('The journal is out of balance: debits :debits do not equal credits :credits.', [
                    'debits' => $debits,
                    'credits' => $credits,
                ]),
            ]);
        }

        if (bccomp($debits, '0.00', 2) !== 1) {
            throw ValidationException::withMessages([
                'lines' => __('A journal must have a value greater than zero.'),
            ]);
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $lines
     */
    private function assertAccountsPostable(array $lines, bool $allowArchived): void
    {
        $ids = array_unique(array_column($lines, 'account_id'));

        $accounts = Account::query()->whereKey($ids)->get()->keyBy('id');

        foreach ($lines as $index => $line) {
            $account = $accounts->get($line['account_id']);

            if (! $account) {
                throw ValidationException::withMessages([
                    "lines.$index.account_id" => __('Account not found.'),
                ]);
            }

            if (! $allowArchived && ! $account->is_active) {
                throw ValidationException::withMessages([
                    "lines.$index.account_id" => __('Account :code is archived and cannot receive new postings.', [
                        'code' => $account->code,
                    ]),
                ]);
            }
        }
    }

    private function money(mixed $value): string
    {
        if (! is_numeric($value)) {
            return '0.00';
        }

        return number_format((float) $value, 2, '.', '');
    }
}
