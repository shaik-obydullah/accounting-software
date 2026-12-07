<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreExpenseRequest;
use App\Models\Account;
use App\Models\Expense;
use App\Models\Setting;
use App\Services\ExpenseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ExpenseController extends Controller
{
    public function __construct(private readonly ExpenseService $expenses) {}

    public function index(): View
    {
        return view('expenses.index', [
            'expenses' => Expense::query()
                ->with(['categoryAccount', 'paymentAccount'])
                ->orderByDesc('date')
                ->orderByDesc('id')
                ->paginate(20),
            'total' => number_format((float) Expense::query()->sum('gross'), 2, '.', ''),
        ]);
    }

    public function create(): View
    {
        return view('expenses.create', [
            'expenseAccounts' => Account::query()
                ->active()
                ->where('type', Account::TYPE_EXPENSE)
                ->orderBy('code')
                ->get(),
            'paymentAccounts' => Account::query()
                ->active()
                ->whereIn('type', [Account::TYPE_ASSET, Account::TYPE_LIABILITY])
                ->orderBy('code')
                ->get(),
            'nextReference' => 'EXP-'.str_pad((string) (Expense::query()->count() + 1), 4, '0', STR_PAD_LEFT),
            'taxLabel' => Setting::taxLabel(),
            'defaultTaxRate' => Setting::defaultTaxRate(),
        ]);
    }

    public function store(StoreExpenseRequest $request): RedirectResponse
    {
        $expense = $this->expenses->record($request->validated());

        return redirect()
            ->route('expenses.index')
            ->with('status', 'expense-recorded')
            ->with('expense_id', $expense->id);
    }
}
