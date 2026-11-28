<?php

use App\Http\Controllers\CashbookController;
use App\Http\Controllers\ChartOfAccountController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\UserController;
use App\Support\Permissions;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : view('auth.login');
})->name('home');

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware(['auth', 'verified', 'permission:'.Permissions::CREATE_INVOICES])
    ->get('/invoices', fn () => view('placeholder', ['title' => 'Invoices']))
    ->name('invoices.index');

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

Route::middleware(['auth', 'verified', 'permission:'.Permissions::APPROVE_JOURNAL_ENTRIES])
    ->get('/journal-entries', fn () => view('placeholder', ['title' => 'Journal Entries']))
    ->name('journal-entries.index');

Route::middleware(['auth', 'verified', 'permission:'.Permissions::VIEW_REPORTS])
    ->get('/reports', fn () => view('placeholder', ['title' => 'Reports']))
    ->name('reports.index');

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
