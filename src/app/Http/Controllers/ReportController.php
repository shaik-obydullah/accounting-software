<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Invoice;
use App\Models\Setting;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function __construct(private readonly ReportService $reports) {}

    public function index(): View
    {
        $start = now()->startOfMonth()->toDateString();
        $end = now()->toDateString();

        $income = $this->reports->incomeStatement($start, $end);

        return view('reports.index', [
            'netProfit' => $this->reports->netProfit($start, $end),
            'revenue' => $income[Account::GROUP_REVENUE]['total'],
            'expenses' => $income[Account::GROUP_OPERATING_EXPENSES]['total'],
            'outstanding' => number_format((float) Invoice::query()->where('status', Invoice::STATUS_POSTED)->sum('gross'), 2, '.', ''),
        ]);
    }

    public function trialBalance(Request $request): View
    {
        $asOf = $request->input('as_of', now()->toDateString());

        $rows = $this->reports->trialBalance($asOf);
        $debit = '0.00';
        $credit = '0.00';

        foreach ($rows as $row) {
            $debit = bcadd($debit, $row['debit'], 2);
            $credit = bcadd($credit, $row['credit'], 2);
        }

        return view('reports.trial-balance', [
            'asOf' => $asOf,
            'rows' => $rows,
            'debitTotal' => $debit,
            'creditTotal' => $credit,
        ]);
    }

    public function incomeStatement(Request $request): View
    {
        $from = $request->input('from', now()->startOfMonth()->toDateString());
        $to = $request->input('to', now()->toDateString());

        $statement = $this->reports->incomeStatement($from, $to);
        $netProfit = $this->reports->netProfit($from, $to);

        return view('reports.income-statement', [
            'from' => $from,
            'to' => $to,
            'statement' => $statement,
            'netProfit' => $netProfit,
        ]);
    }

    public function balanceSheet(Request $request): View
    {
        $asOf = $request->input('as_of', now()->toDateString());

        return view('reports.balance-sheet', [
            'asOf' => $asOf,
            'sheet' => $this->reports->balanceSheet($asOf),
        ]);
    }

    public function cashFlow(Request $request): View
    {
        $from = $request->input('from', now()->startOfMonth()->toDateString());
        $to = $request->input('to', now()->toDateString());

        return view('reports.cash-flow', [
            'from' => $from,
            'to' => $to,
            'flow' => $this->reports->cashFlow($from, $to),
        ]);
    }

    public function generalLedger(Request $request): View
    {
        $from = $request->input('from', now()->startOfMonth()->toDateString());
        $to = $request->input('to', now()->toDateString());
        $accounts = Account::query()->orderBy('code')->get();
        $account = $accounts->firstWhere('id', (int) $request->input('account_id')) ?? $accounts->first();

        return view('reports.general-ledger', [
            'from' => $from,
            'to' => $to,
            'accounts' => $accounts,
            'ledger' => $account ? $this->reports->generalLedger($account, $from, $to) : null,
        ]);
    }

    public function vat(Request $request): View
    {
        $start = match (Setting::vatFilingFrequency()) {
            'monthly' => now()->startOfMonth(),
            'annual' => now()->startOfYear(),
            default => now()->startOfQuarter(),
        };

        $from = $request->input('from', $start->toDateString());
        $to = $request->input('to', now()->toDateString());

        return view('reports.vat', [
            'from' => $from,
            'to' => $to,
            'summary' => $this->reports->vatSummary($from, $to),
            'taxLabel' => Setting::taxLabel(),
        ]);
    }
}
