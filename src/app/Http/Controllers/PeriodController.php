<?php

namespace App\Http\Controllers;

use App\Models\Period;
use App\Services\PeriodService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PeriodController extends Controller
{
    public function __construct(private readonly PeriodService $periods) {}

    public function index(): View
    {
        // Make sure the current and next periods exist so users can see what is open.
        Period::forDate(now());
        Period::forDate(now()->addMonthNoOverflow());

        return view('periods.index', [
            'periods' => Period::query()->orderByDesc('start')->paginate(24),
        ]);
    }

    public function close(Period $period): RedirectResponse
    {
        $this->periods->close($period);

        return redirect()
            ->route('periods.index')
            ->with('status', 'period-closed');
    }

    public function reopen(Period $period): RedirectResponse
    {
        $this->periods->reopen($period);

        return redirect()
            ->route('periods.index')
            ->with('status', 'period-reopened');
    }
}
