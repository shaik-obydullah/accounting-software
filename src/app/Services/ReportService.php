<?php

namespace App\Services;

use App\Models\Account;
use App\Models\BankAccount;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class ReportService
{
    /**
     * Debit and credit totals per account for posted journals.
     *
     * @return Collection<int, object{account_id: int, debits: string, credits: string}>
     */
    public function movements(?string $from, string $to): Collection
    {
        return JournalLine::query()
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
            ->where('journal_entries.status', JournalEntry::STATUS_POSTED)
            ->when($from, fn ($query) => $query->whereDate('journal_entries.date', '>=', $from))
            ->whereDate('journal_entries.date', '<=', $to)
            ->groupBy('journal_lines.account_id')
            ->selectRaw('journal_lines.account_id as account_id, COALESCE(SUM(journal_lines.debit), 0) as debits, COALESCE(SUM(journal_lines.credit), 0) as credits')
            ->get()
            ->keyBy('account_id');
    }

    /**
     * @return Collection<int, object{account_id: int, debits: string, credits: string}>
     */
    public function balancesAsOf(string $date): Collection
    {
        return $this->movements(null, $date);
    }

    /**
     * @return array<int, array{account: Account, debit: string, credit: string}>
     */
    public function trialBalance(string $asOf): array
    {
        $accounts = Account::query()->orderBy('code')->get();
        $movements = $this->balancesAsOf($asOf);

        $rows = [];

        foreach ($accounts as $account) {
            $movement = $movements->get($account->id);
            $debits = (string) ($movement->debits ?? '0');
            $credits = (string) ($movement->credits ?? '0');

            if (bccomp($debits, '0.00', 2) === 0 && bccomp($credits, '0.00', 2) === 0) {
                continue;
            }

            [$debit, $credit] = $this->splitBalance($account, $debits, $credits);

            $rows[] = ['account' => $account, 'debit' => $debit, 'credit' => $credit];
        }

        return $rows;
    }

    /**
     * @return array<string, array{accounts: array<int, array{account: Account, amount: string}>, total: string}>
     */
    public function incomeStatement(string $from, string $to): array
    {
        $movements = $this->movements($from, $to);
        $accounts = Account::query()->orderBy('code')->get();

        $groups = [
            Account::GROUP_REVENUE => [],
            Account::GROUP_COST_OF_SALES => [],
            Account::GROUP_OPERATING_EXPENSES => [],
        ];

        foreach ($accounts as $account) {
            $movement = $movements->get($account->id);

            if (! $movement) {
                continue;
            }

            $debits = (string) $movement->debits;
            $credits = (string) $movement->credits;
            $group = $account->reportGroup();

            if (! array_key_exists($group, $groups)) {
                continue;
            }

            $amount = $group === Account::GROUP_REVENUE
                ? bcsub($credits, $debits, 2)
                : bcsub($debits, $credits, 2);

            if (bccomp($amount, '0.00', 2) === 0) {
                continue;
            }

            $groups[$group][] = ['account' => $account, 'amount' => $amount];
        }

        $result = [];

        foreach ($groups as $group => $lines) {
            $result[$group] = [
                'accounts' => $lines,
                'total' => $this->sumLines($lines),
            ];
        }

        return $result;
    }

    /**
     * @return array{assets: array<string, array<int, array{account: Account, amount: string}>>, liabilities: array<string, array<int, array{account: Account, amount: string}>>, equity: array<string, array<int, array{account: Account, amount: string}>>, totals: array<string, string>}
     */
    public function balanceSheet(string $asOf): array
    {
        $movements = $this->balancesAsOf($asOf);
        $accounts = Account::query()->orderBy('code')->get();

        $sections = ['assets' => [], 'liabilities' => [], 'equity' => []];
        $totalAssets = '0.00';
        $totalLiabilities = '0.00';
        $totalEquity = '0.00';

        foreach ($accounts as $account) {
            $movement = $movements->get($account->id);

            if (! $movement) {
                continue;
            }

            $debits = (string) $movement->debits;
            $credits = (string) $movement->credits;

            if ($account->type === Account::TYPE_ASSET) {
                $amount = bcsub($debits, $credits, 2);
                $section = 'assets';
                $totalAssets = bcadd($totalAssets, $amount, 2);
            } elseif ($account->type === Account::TYPE_LIABILITY) {
                $amount = bcsub($credits, $debits, 2);
                $section = 'liabilities';
                $totalLiabilities = bcadd($totalLiabilities, $amount, 2);
            } elseif ($account->type === Account::TYPE_EQUITY) {
                $amount = bcsub($credits, $debits, 2);
                $section = 'equity';
                $totalEquity = bcadd($totalEquity, $amount, 2);
            } else {
                continue;
            }

            if (bccomp($amount, '0.00', 2) === 0) {
                continue;
            }

            $sections[$section][$account->reportGroup()][] = ['account' => $account, 'amount' => $amount];
        }

        // Retained earnings / current-year result is always derived, never written over history.
        $netProfit = $this->netProfit(null, $asOf);

        if (bccomp($netProfit, '0.00', 2) !== 0) {
            $sections['equity'][Account::GROUP_EQUITY][] = [
                'account' => new Account(['code' => '—', 'name' => 'Current Year Earnings', 'type' => Account::TYPE_EQUITY]),
                'amount' => $netProfit,
            ];
            $totalEquity = bcadd($totalEquity, $netProfit, 2);
        }

        return [
            'assets' => $sections['assets'],
            'liabilities' => $sections['liabilities'],
            'equity' => $sections['equity'],
            'totals' => [
                'assets' => $totalAssets,
                'liabilities' => $totalLiabilities,
                'equity' => $totalEquity,
                'liabilities_equity' => bcadd($totalLiabilities, $totalEquity, 2),
            ],
        ];
    }

    public function netProfit(?string $from, string $to): string
    {
        $statement = $this->incomeStatement($from ?? '1970-01-01', $to);

        $revenue = $statement[Account::GROUP_REVENUE]['total'];
        $costOfSales = $statement[Account::GROUP_COST_OF_SALES]['total'];
        $expenses = $statement[Account::GROUP_OPERATING_EXPENSES]['total'];

        return bcsub(bcsub($revenue, $costOfSales, 2), $expenses, 2);
    }

    /**
     * @return array<int, array{account: Account, amount: string}>
     */
    public function accountBalancesForType(string $type, string $asOf): array
    {
        $movements = $this->balancesAsOf($asOf);
        $rows = [];

        foreach (Account::query()->where('type', $type)->orderBy('code')->get() as $account) {
            $movement = $movements->get($account->id);
            $debits = (string) ($movement->debits ?? '0');
            $credits = (string) ($movement->credits ?? '0');
            $amount = $type === Account::TYPE_ASSET
                ? bcsub($debits, $credits, 2)
                : bcsub($credits, $debits, 2);

            if (bccomp($amount, '0.00', 2) === 0) {
                continue;
            }

            $rows[] = ['account' => $account, 'amount' => $amount];
        }

        return $rows;
    }

    /**
     * @return array{opening: string, closing: string, movement: string, operating: string, investing: string, financing: string, lines: array<int, array{journal: JournalEntry, date: string, description: string, amount: string, classification: string}>}
     */
    public function cashFlow(string $from, string $to): array
    {
        $cashAccountIds = $this->cashAccountIds();
        $opening = $this->cashBalanceAsOf(Carbon::parse($from)->subDay()->toDateString(), $cashAccountIds);
        $closing = $this->cashBalanceAsOf($to, $cashAccountIds);

        $journals = JournalEntry::query()
            ->posted()
            ->with(['lines.account'])
            ->whereDate('date', '>=', $from)
            ->whereDate('date', '<=', $to)
            ->orderBy('date')
            ->orderBy('id')
            ->get();

        $operating = '0.00';
        $investing = '0.00';
        $financing = '0.00';
        $lines = [];

        foreach ($journals as $journal) {
            $cashLines = $journal->lines->filter(fn (JournalLine $line) => in_array($line->account_id, $cashAccountIds, true));
            $nonCashLines = $journal->lines->reject(fn (JournalLine $line) => in_array($line->account_id, $cashAccountIds, true));

            if ($cashLines->isEmpty() || $nonCashLines->isEmpty()) {
                continue;
            }

            $cashDelta = '0.00';

            foreach ($cashLines as $line) {
                $cashDelta = bcadd($cashDelta, bcsub((string) $line->debit, (string) $line->credit, 2), 2);
            }

            $classification = $nonCashLines->first()->account?->cash_flow_classification ?: 'Operating';

            match ($classification) {
                'Investing' => $investing = bcadd($investing, $cashDelta, 2),
                'Financing' => $financing = bcadd($financing, $cashDelta, 2),
                default => $operating = bcadd($operating, $cashDelta, 2),
            };

            $lines[] = [
                'journal' => $journal,
                'date' => $journal->date->toDateString(),
                'description' => $journal->description,
                'amount' => $cashDelta,
                'classification' => $classification,
            ];
        }

        return [
            'opening' => $opening,
            'closing' => $closing,
            'movement' => bcsub($closing, $opening, 2),
            'operating' => $operating,
            'investing' => $investing,
            'financing' => $financing,
            'lines' => $lines,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function generalLedger(Account $account, string $from, string $to): array
    {
        $openingBalances = $this->balancesAsOf(Carbon::parse($from)->subDay()->toDateString());
        $opening = $openingBalances->get($account->id);
        $running = $this->signedBalance($account, (string) ($opening->debits ?? '0'), (string) ($opening->credits ?? '0'));

        $lines = JournalLine::query()
            ->with(['entry'])
            ->where('account_id', $account->id)
            ->whereHas('entry', function ($query) use ($from, $to) {
                $query->posted()->whereDate('date', '>=', $from)->whereDate('date', '<=', $to);
            })
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
            ->orderBy('journal_entries.date')
            ->orderBy('journal_entries.id')
            ->orderBy('journal_lines.id')
            ->select('journal_lines.*')
            ->get();

        $rows = [];
        $totalDebit = '0.00';
        $totalCredit = '0.00';

        foreach ($lines as $line) {
            $running = bcadd($running, $this->signedBalance($account, (string) $line->debit, (string) $line->credit), 2);
            $totalDebit = bcadd($totalDebit, (string) $line->debit, 2);
            $totalCredit = bcadd($totalCredit, (string) $line->credit, 2);

            $rows[] = ['line' => $line, 'balance' => $running];
        }

        return [
            'account' => $account,
            'opening' => $this->signedBalance($account, (string) ($opening->debits ?? '0'), (string) ($opening->credits ?? '0')),
            'closing' => $running,
            'debit_total' => $totalDebit,
            'credit_total' => $totalCredit,
            'rows' => $rows,
        ];
    }

    /**
     * @return array{output_vat: string, input_vat: string, net: string, sales: string, purchases: string}
     */
    public function vatSummary(string $from, string $to): array
    {
        $movements = $this->movements($from, $to);
        $output = $movements->get(app(LedgerAccounts::class)->optional(LedgerAccounts::OUTPUT_VAT)?->id);
        $input = $movements->get(app(LedgerAccounts::class)->optional(LedgerAccounts::INPUT_VAT)?->id);

        $outputVat = $output ? bcsub((string) $output->credits, (string) $output->debits, 2) : '0.00';
        $inputVat = $input ? bcsub((string) $input->debits, (string) $input->credits, 2) : '0.00';

        $salesMovement = $movements->get(app(LedgerAccounts::class)->optional(LedgerAccounts::SALES)?->id);
        $purchasesMovement = $movements->get(app(LedgerAccounts::class)->optional(LedgerAccounts::OPERATING_EXPENSES)?->id);

        return [
            'output_vat' => $outputVat,
            'input_vat' => $inputVat,
            'net' => bcsub($outputVat, $inputVat, 2),
            'sales' => $salesMovement ? bcsub((string) $salesMovement->credits, (string) $salesMovement->debits, 2) : '0.00',
            'purchases' => $purchasesMovement ? bcsub((string) $purchasesMovement->debits, (string) $purchasesMovement->credits, 2) : '0.00',
        ];
    }

    /**
     * @return array<int, int>
     */
    public function cashAccountIds(): array
    {
        $bankIds = BankAccount::query()->pluck('account_id')->all();
        $fallback = Account::query()
            ->whereIn('code', [LedgerAccounts::CASH, LedgerAccounts::BANK, '1020'])
            ->pluck('id')
            ->all();

        return array_values(array_unique(array_merge($bankIds, $fallback)));
    }

    /**
     * @param  array<int, int>  $cashAccountIds
     */
    private function cashBalanceAsOf(string $date, array $cashAccountIds): string
    {
        if ($cashAccountIds === []) {
            return '0.00';
        }

        $movements = $this->balancesAsOf($date);
        $balance = '0.00';

        foreach ($cashAccountIds as $id) {
            $movement = $movements->get($id);

            if (! $movement) {
                continue;
            }

            $balance = bcadd($balance, bcsub((string) $movement->debits, (string) $movement->credits, 2), 2);
        }

        return $balance;
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function splitBalance(Account $account, string $debits, string $credits): array
    {
        $signed = $this->signedBalance($account, $debits, $credits);

        if (bccomp($signed, '0.00', 2) >= 0) {
            return $account->normal_balance === Account::NORMAL_DEBIT
                ? [$signed, '0.00']
                : ['0.00', $signed];
        }

        $absolute = bcmul($signed, '-1', 2);

        return $account->normal_balance === Account::NORMAL_DEBIT
            ? ['0.00', $absolute]
            : [$absolute, '0.00'];
    }

    private function signedBalance(Account $account, string $debits, string $credits): string
    {
        return $account->normal_balance === Account::NORMAL_DEBIT
            ? bcsub($debits, $credits, 2)
            : bcsub($credits, $debits, 2);
    }

    /**
     * @param  array<int, array{account: Account, amount: string}>  $lines
     */
    private function sumLines(array $lines): string
    {
        $total = '0.00';

        foreach ($lines as $line) {
            $total = bcadd($total, $line['amount'], 2);
        }

        return $total;
    }
}
