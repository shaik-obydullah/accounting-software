<?php

use App\Http\Controllers\AiAssistantController;
use App\Http\Controllers\AuditController;
use App\Http\Controllers\BankController;
use App\Http\Controllers\CashbookController;
use App\Http\Controllers\ChartOfAccountController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\JournalEntryController;
use App\Http\Controllers\PeriodController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\UserController;
use App\Support\Permissions;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : view('auth.login');
})->name('home');

Route::get('/dashboard', DashboardController::class)
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware(['auth', 'verified', 'permission:'.Permissions::VIEW_INVOICES])
    ->controller(InvoiceController::class)
    ->group(function () {
        Route::get('/invoices', 'index')->name('invoices.index');

        Route::middleware('permission:'.Permissions::CREATE_INVOICES)->group(function () {
            Route::get('/invoices/create', 'create')->name('invoices.create');
            Route::post('/invoices', 'store')->name('invoices.store');
        });

        Route::get('/invoices/{invoice}', 'show')->name('invoices.show');

        Route::middleware('permission:'.Permissions::EDIT_INVOICES)->group(function () {
            Route::post('/invoices/{invoice}/post', 'post')->name('invoices.post');
            Route::post('/invoices/{invoice}/void', 'void')->name('invoices.void');
            Route::post('/invoices/{invoice}/paid', 'markPaid')->name('invoices.paid');
        });
    });

Route::middleware(['auth', 'verified', 'permission:'.Permissions::VIEW_EXPENSES])
    ->controller(ExpenseController::class)
    ->group(function () {
        Route::get('/expenses', 'index')->name('expenses.index');

        Route::middleware('permission:'.Permissions::CREATE_EXPENSES)->group(function () {
            Route::get('/expenses/create', 'create')->name('expenses.create');
            Route::post('/expenses', 'store')->name('expenses.store');
        });
    });

Route::middleware(['auth', 'verified', 'permission:'.Permissions::VIEW_CASHBOOK])
    ->controller(CashbookController::class)
    ->group(function () {
        Route::get('/cashbook', 'index')->name('cashbook.index');

        Route::middleware('permission:'.Permissions::CREATE_CASHBOOK_TRANSACTIONS)->group(function () {
            Route::get('/cashbook/create', 'create')->name('cashbook.create');
            Route::post('/cashbook', 'store')->name('cashbook.store');
        });

        Route::delete('/cashbook/{cashbookTransaction}', 'destroy')
            ->middleware('permission:'.Permissions::VOID_CASHBOOK_TRANSACTIONS)
            ->name('cashbook.destroy');
    });

Route::middleware(['auth', 'verified', 'permission:'.Permissions::VIEW_JOURNALS])
    ->controller(JournalEntryController::class)
    ->group(function () {
        Route::get('/journal-entries', 'index')->name('journal-entries.index');

        Route::middleware('permission:'.Permissions::CREATE_JOURNALS)->group(function () {
            Route::get('/journal-entries/create', 'create')->name('journal-entries.create');
            Route::post('/journal-entries', 'store')->name('journal-entries.store');
        });

        Route::get('/journal-entries/{journalEntry}', 'show')->name('journal-entries.show');

        Route::post('/journal-entries/{journalEntry}/post', 'post')
            ->middleware('permission:'.Permissions::POST_JOURNALS)
            ->name('journal-entries.post');

        Route::post('/journal-entries/{journalEntry}/reverse', 'reverse')
            ->middleware('permission:'.Permissions::REVERSE_JOURNALS)
            ->name('journal-entries.reverse');
    });

Route::middleware(['auth', 'verified', 'permission:'.Permissions::VIEW_BANK])
    ->controller(BankController::class)
    ->group(function () {
        Route::get('/bank', 'index')->name('bank.index');
        Route::get('/bank/{bankAccount}', 'show')->name('bank.show');

        Route::middleware('permission:'.Permissions::MANAGE_BANK)->group(function () {
            Route::get('/bank/{bankAccount}/transactions/create', 'createTransaction')->name('bank.transactions.create');
            Route::post('/bank/transactions', 'storeTransaction')->name('bank.transactions.store');
        });

        Route::middleware('permission:'.Permissions::RECONCILE_BANK)->group(function () {
            Route::post('/bank/{bankAccount}/import', 'import')->name('bank.import');
            Route::post('/bank/{bankAccount}/auto-match', 'autoMatch')->name('bank.auto-match');
            Route::post('/bank/{bankAccount}/match', 'match')->name('bank.match');
            Route::post('/bank/{bankAccount}/unmatch/{line}', 'unmatch')->name('bank.unmatch');
        });
    });

Route::middleware(['auth', 'verified', 'permission:'.Permissions::VIEW_REPORTS])
    ->controller(ReportController::class)
    ->prefix('reports')
    ->name('reports.')
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/trial-balance', 'trialBalance')->name('trial-balance');
        Route::get('/income-statement', 'incomeStatement')->name('income-statement');
        Route::get('/balance-sheet', 'balanceSheet')->name('balance-sheet');
        Route::get('/cash-flow', 'cashFlow')->name('cash-flow');
        Route::get('/general-ledger', 'generalLedger')->name('general-ledger');
        Route::get('/vat', 'vat')->name('vat');
    });

Route::middleware(['auth', 'verified', 'permission:'.Permissions::VIEW_REPORTS])
    ->controller(AiAssistantController::class)
    ->prefix('ai')
    ->name('ai.')
    ->group(function () {
        Route::get('/assistant', 'index')->name('assistant');
        Route::post('/assistant', 'ask')->name('assistant.ask');
        Route::post('/assistant/clear', 'clear')->name('assistant.clear');
    });

Route::middleware(['auth', 'verified', 'permission:'.Permissions::MANAGE_PERIODS])
    ->controller(PeriodController::class)
    ->group(function () {
        Route::get('/periods', 'index')->name('periods.index');
        Route::post('/periods/{period}/close', 'close')->name('periods.close');
        Route::post('/periods/{period}/reopen', 'reopen')->name('periods.reopen');
    });

Route::middleware(['auth', 'verified', 'permission:'.Permissions::VIEW_AUDIT])
    ->get('/audit', [AuditController::class, 'index'])
    ->name('audit.index');

Route::middleware(['auth', 'verified', 'permission:'.Permissions::MANAGE_CHART_OF_ACCOUNTS])
    ->resource('chart-of-accounts', ChartOfAccountController::class)
    ->except(['show']);

Route::middleware(['auth', 'verified', 'permission:'.Permissions::MANAGE_USERS])
    ->controller(UserController::class)
    ->group(function () {
        Route::get('/users', 'index')->name('users.index');
        Route::get('/users/{user}/edit', 'edit')->name('users.edit');
        Route::patch('/users/{user}', 'update')->name('users.update');
    });

Route::middleware(['auth', 'verified', 'permission:'.Permissions::MANAGE_SETTINGS])
    ->controller(SettingController::class)
    ->group(function () {
        Route::get('/settings', 'edit')->name('settings.edit');
        Route::put('/settings', 'update')->name('settings.update');
    });

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
