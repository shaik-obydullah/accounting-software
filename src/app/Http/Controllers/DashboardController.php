<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Invoice;
use App\Models\JournalEntry;
use App\Services\ReportService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly ReportService $reports) {}

    public function __invoke(): View
    {
        $from = now()->startOfMonth()->toDateString();
        $to = now()->toDateString();

        $income = $this->reports->incomeStatement($from, $to);
        $cash = $this->reports->cashFlow($from, $to);

        return view('dashboard', [
            'from' => $from,
            'to' => $to,
            'revenue' => $income[Account::GROUP_REVENUE]['total'],
            'expenses' => $income[Account::GROUP_OPERATING_EXPENSES]['total'],
            'netProfit' => $this->reports->netProfit($from, $to),
            'outstanding' => number_format((float) Invoice::query()
                ->where('status', Invoice::STATUS_POSTED)
                ->sum('gross'), 2, '.', ''),
            'cashBalance' => $cash['closing'],
            'recentInvoices' => Invoice::query()
                ->orderByDesc('date')
                ->orderByDesc('id')
                ->limit(5)
                ->get(),
            'recentJournals' => JournalEntry::query()
                ->with('lines')
                ->posted()
                ->orderByDesc('date')
                ->orderByDesc('id')
                ->limit(5)
                ->get(),
        ]);
    }
}
