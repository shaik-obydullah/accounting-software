<?php

namespace App\Http\Controllers;

use App\Actions\RecordCashbookTransaction;
use App\Actions\VoidCashbookTransaction;
use App\Http\Requests\StoreCashbookRequest;
use App\Models\Account;
use App\Models\CashbookTransaction;
use App\Support\CashbookBalance;
use App\Support\LedgerBalance;
use App\Support\Permissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CashbookController extends Controller
{
    public function index(): View
    {
        $cashAccounts = Account::query()
            ->active()
            ->where('type', Account::TYPE_ASSET)
            ->orderBy('code')
            ->get();

        $cashAccount = $cashAccounts->firstWhere('id', (int) request('cash_account_id'))
            ?? $cashAccounts->first();

        $transactions = CashbookTransaction::query()
            ->with(['cashAccount', 'counterAccount'])
            ->when($cashAccount, fn ($query) => $query->where('cash_account_id', $cashAccount->id))
            ->orderBy('date')
            ->orderBy('id')
            ->paginate(15)
            ->withQueryString();

        $first = $transactions->first();
        $openingBalance = $cashAccount
            ? ($first
                ? CashbookBalance::before($cashAccount->id, $first->date->toDateString(), $first->id)
                : CashbookBalance::for($cashAccount))
            : '0.00';

        $rows = CashbookBalance::withRunningBalances($transactions->items(), $openingBalance);

        return view('cashbook.index', [
            'transactions' => $transactions,
            'rows' => $rows,
            'cashAccounts' => $cashAccounts,
            'cashAccount' => $cashAccount,
            'cashbookBalance' => $cashAccount ? CashbookBalance::for($cashAccount) : '0.00',
            'ledgerBalance' => $cashAccount ? LedgerBalance::for($cashAccount) : '0.00',
            'canVoid' => (bool) auth()->user()?->can(Permissions::VOID_CASHBOOK_TRANSACTIONS),
        ]);
    }

    public function create(): View
    {
        return view('cashbook.create', [
            'cashAccounts' => Account::query()
                ->active()
                ->where('type', Account::TYPE_ASSET)
                ->orderBy('code')
                ->get(),
            'counterAccounts' => Account::query()->active()->orderBy('code')->get(),
            'receiptTypes' => [Account::TYPE_INCOME, Account::TYPE_EQUITY, Account::TYPE_LIABILITY, Account::TYPE_ASSET],
            'paymentTypes' => [Account::TYPE_EXPENSE, Account::TYPE_LIABILITY, Account::TYPE_EQUITY, Account::TYPE_ASSET],
        ]);
    }

    public function store(StoreCashbookRequest $request): RedirectResponse
    {
        app(RecordCashbookTransaction::class)->handle($request->validated());

        return redirect()
            ->route('cashbook.index', ['cash_account_id' => $request->input('cash_account_id')])
            ->with('status', 'cashbook-transaction-created');
    }

    public function destroy(CashbookTransaction $cashbookTransaction): RedirectResponse
    {
        app(VoidCashbookTransaction::class)->handle($cashbookTransaction);

        return redirect()
            ->route('cashbook.index', ['cash_account_id' => $cashbookTransaction->cash_account_id])
            ->with('status', 'cashbook-transaction-voided');
    }
}
