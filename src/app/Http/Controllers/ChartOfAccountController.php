<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreChartOfAccountRequest;
use App\Http\Requests\UpdateChartOfAccountRequest;
use App\Models\Account;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ChartOfAccountController extends Controller
{
    public function index(): View
    {
        $search = trim((string) request('search', ''));
        $type = request('type');
        $status = request('status');

        $accounts = Account::query()
            ->with('parent')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%");
                });
            })
            ->when(in_array($type, Account::TYPES, true), fn ($query) => $query->where('type', $type))
            ->when($status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($status === 'archived', fn ($query) => $query->where('is_active', false))
            ->orderBy('code')
            ->paginate(15)
            ->withQueryString();

        return view('chart-of-accounts.index', [
            'accounts' => $accounts,
            'types' => Account::TYPES,
            'filters' => [
                'search' => $search,
                'type' => in_array($type, Account::TYPES, true) ? $type : '',
                'status' => in_array($status, ['active', 'archived'], true) ? $status : '',
            ],
        ]);
    }

    public function create(): View
    {
        return view('chart-of-accounts.create', [
            'account' => new Account(['is_active' => true]),
            'types' => Account::TYPES,
            'reportGroupsByType' => Account::reportGroupsByType(),
            'defaultNormalBalances' => Account::normalBalancesByType(),
            'parents' => Account::query()->orderBy('code')->get(),
        ]);
    }

    public function store(StoreChartOfAccountRequest $request): RedirectResponse
    {
        Account::create($request->validated());

        return redirect()
            ->route('chart-of-accounts.index')
            ->with('status', 'account-created');
    }

    public function edit(Account $chartOfAccount): View
    {
        return view('chart-of-accounts.edit', [
            'account' => $chartOfAccount,
            'types' => Account::TYPES,
            'reportGroupsByType' => Account::reportGroupsByType(),
            'defaultNormalBalances' => Account::normalBalancesByType(),
            'parents' => Account::query()->whereKeyNot($chartOfAccount->id)->orderBy('code')->get(),
        ]);
    }

    public function update(UpdateChartOfAccountRequest $request, Account $chartOfAccount): RedirectResponse
    {
        $chartOfAccount->update($request->validated());

        return redirect()
            ->route('chart-of-accounts.edit', $chartOfAccount)
            ->with('status', 'account-updated');
    }

    public function destroy(Account $chartOfAccount): RedirectResponse
    {
        if ($chartOfAccount->hasPostedActivity()) {
            $chartOfAccount->update(['is_active' => false]);

            return redirect()
                ->route('chart-of-accounts.index')
                ->with('status', 'account-archived');
        }

        $chartOfAccount->delete();

        return redirect()
            ->route('chart-of-accounts.index')
            ->with('status', 'account-deleted');
    }
}
