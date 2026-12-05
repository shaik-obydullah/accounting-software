<?php

namespace App\Http\Controllers;

use App\Http\Requests\ImportBankStatementRequest;
use App\Http\Requests\StoreBankTransactionRequest;
use App\Models\Account;
use App\Models\BankAccount;
use App\Models\BankStatementLine;
use App\Models\BankTransaction;
use App\Services\BankService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BankController extends Controller
{
    public function __construct(private readonly BankService $bank) {}

    public function index(): View
    {
        $accounts = BankAccount::query()
            ->with('account')
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $summaries = $accounts->mapWithKeys(fn (BankAccount $bankAccount) => [
            $bankAccount->id => $this->bank->summary($bankAccount),
        ]);

        return view('bank.index', [
            'accounts' => $accounts,
            'summaries' => $summaries,
        ]);
    }

    public function show(BankAccount $bankAccount): View
    {
        $bankAccount->load('account');

        $transactions = BankTransaction::query()
            ->with('contraAccount')
            ->where('bank_account_id', $bankAccount->id)
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->paginate(15, ['*'], 'transactions_page')
            ->withQueryString();

        $statementLines = BankStatementLine::query()
            ->with('matchedTransaction')
            ->where('bank_account_id', $bankAccount->id)
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->paginate(20, ['*'], 'statement_page')
            ->withQueryString();

        $unmatchedTransactions = BankTransaction::query()
            ->where('bank_account_id', $bankAccount->id)
            ->where('reconciled', false)
            ->orderByDesc('date')
            ->limit(100)
            ->get();

        return view('bank.show', [
            'bankAccount' => $bankAccount,
            'transactions' => $transactions,
            'statementLines' => $statementLines,
            'unmatchedTransactions' => $unmatchedTransactions,
            'summary' => $this->bank->summary($bankAccount),
        ]);
    }

    public function createTransaction(BankAccount $bankAccount): View
    {
        return view('bank.create-transaction', [
            'bankAccount' => $bankAccount,
            'contraAccounts' => Account::query()->active()->orderBy('code')->get(),
        ]);
    }

    public function storeTransaction(StoreBankTransactionRequest $request): RedirectResponse
    {
        $transaction = $this->bank->record($request->validated());

        return redirect()
            ->route('bank.show', $transaction->bank_account_id)
            ->with('status', 'bank-transaction-recorded');
    }

    public function import(ImportBankStatementRequest $request): RedirectResponse
    {
        $bankAccount = BankAccount::query()->findOrFail($request->integer('bank_account_id'));
        $result = $this->bank->importCsv($bankAccount, $request->file('statement')->get());

        return redirect()
            ->route('bank.show', $bankAccount)
            ->with('status', 'bank-statement-imported')
            ->with('import_result', $result);
    }

    public function autoMatch(BankAccount $bankAccount): RedirectResponse
    {
        $matched = $this->bank->autoMatch($bankAccount);

        return redirect()
            ->route('bank.show', $bankAccount)
            ->with('status', 'bank-auto-matched')
            ->with('matched_count', $matched);
    }

    public function match(Request $request, BankAccount $bankAccount): RedirectResponse
    {
        $data = $request->validate([
            'statement_line_id' => ['required', 'integer'],
            'bank_transaction_id' => ['required', 'integer'],
        ]);

        $line = BankStatementLine::query()
            ->where('bank_account_id', $bankAccount->id)
            ->findOrFail($data['statement_line_id']);

        $transaction = BankTransaction::query()
            ->where('bank_account_id', $bankAccount->id)
            ->findOrFail($data['bank_transaction_id']);

        $this->bank->match($line, $transaction);

        return redirect()
            ->route('bank.show', $bankAccount)
            ->with('status', 'bank-reconciled');
    }

    public function unmatch(BankAccount $bankAccount, BankStatementLine $line): RedirectResponse
    {
        abort_unless((int) $line->bank_account_id === (int) $bankAccount->id, 404);

        $this->bank->unmatch($line);

        return redirect()
            ->route('bank.show', $bankAccount)
            ->with('status', 'bank-unreconciled');
    }
}
