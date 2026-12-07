<x-app-layout>
    @php
        $user = auth()->user();
        $can = fn (string $permission): bool => $user->can($permission);
    @endphp

    <x-slot name="header">
        <div class="flex flex-col gap-1 sm:flex-row sm:items-end sm:justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Dashboard') }}
            </h2>
            <p class="text-sm text-gray-500">
                {{ __('Month to date') }}: {{ \App\Models\Setting::formatDate(\Illuminate\Support\Carbon::parse($from)) }}
                &ndash; {{ \App\Models\Setting::formatDate(\Illuminate\Support\Carbon::parse($to)) }}
            </p>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="w-full px-3 sm:px-5 lg:px-6 space-y-6">
            <section aria-labelledby="overview-heading">
                <div class="flex items-center justify-between">
                    <h3 id="overview-heading" class="text-base font-semibold text-gray-900">
                        {{ __('Financial overview') }}
                    </h3>
                    <span class="text-xs text-gray-500">{{ __('Posted ledger only') }}</span>
                </div>

                <div class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
                    <div class="rounded-lg bg-white p-5 shadow-sm ring-1 ring-gray-200">
                        <p class="text-sm font-medium text-gray-500">{{ __('Revenue this month') }}</p>
                        <p class="mt-2 text-2xl font-semibold text-gray-900">{{ \App\Models\Setting::formatMoney($revenue) }}</p>
                        <p class="mt-1 text-xs text-gray-400">{{ __('Net of :tax and sales returns.', ['tax' => \App\Models\Setting::taxLabel()]) }}</p>
                    </div>

                    <div class="rounded-lg bg-white p-5 shadow-sm ring-1 ring-gray-200">
                        <p class="text-sm font-medium text-gray-500">{{ __('Expenses this month') }}</p>
                        <p class="mt-2 text-2xl font-semibold text-gray-900">{{ \App\Models\Setting::formatMoney($expenses) }}</p>
                        <p class="mt-1 text-xs text-gray-400">{{ __('Operating expenses.') }}</p>
                    </div>

                    <div class="rounded-lg bg-white p-5 shadow-sm ring-1 ring-gray-200">
                        <p class="text-sm font-medium text-gray-500">{{ __('Net profit this month') }}</p>
                        <p class="mt-2 text-2xl font-semibold {{ (float) $netProfit < 0 ? 'text-red-700' : 'text-gray-900' }}">{{ \App\Models\Setting::formatMoney($netProfit) }}</p>
                        <p class="mt-1 text-xs text-gray-400">{{ __('Revenue less cost of sales and expenses.') }}</p>
                    </div>

                    <div class="rounded-lg bg-white p-5 shadow-sm ring-1 ring-gray-200">
                        <p class="text-sm font-medium text-gray-500">{{ __('Outstanding invoices') }}</p>
                        <p class="mt-2 text-2xl font-semibold text-gray-900">{{ \App\Models\Setting::formatMoney($outstanding) }}</p>
                        <p class="mt-1 text-xs text-gray-400">{{ __('Posted, awaiting payment.') }}</p>
                    </div>

                    <div class="rounded-lg bg-white p-5 shadow-sm ring-1 ring-gray-200">
                        <p class="text-sm font-medium text-gray-500">{{ __('Cash &amp; bank balance') }}</p>
                        <p class="mt-2 text-2xl font-semibold text-gray-900">{{ \App\Models\Setting::formatMoney($cashBalance) }}</p>
                        <p class="mt-1 text-xs text-gray-400">{{ __('Across cash, bank and clearing accounts.') }}</p>
                    </div>
                </div>
            </section>

            <section aria-labelledby="quick-actions-heading">
                <h3 id="quick-actions-heading" class="text-base font-semibold text-gray-900">
                    {{ __('Quick actions') }}
                </h3>

                <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @if ($can(\App\Support\Permissions::CREATE_INVOICES))
                        <a href="{{ route('invoices.create') }}" class="block rounded-lg bg-white p-5 shadow-sm ring-1 ring-gray-200 transition hover:ring-indigo-300">
                            <span class="text-sm font-semibold text-indigo-700">{{ __('Create invoice') }} &rarr;</span>
                            <p class="mt-1 text-sm text-gray-600">{{ __('Raise a sales invoice and post it to the ledger.') }}</p>
                        </a>
                    @endif

                    @if ($can(\App\Support\Permissions::CREATE_EXPENSES))
                        <a href="{{ route('expenses.create') }}" class="block rounded-lg bg-white p-5 shadow-sm ring-1 ring-gray-200 transition hover:ring-indigo-300">
                            <span class="text-sm font-semibold text-indigo-700">{{ __('Record expense') }} &rarr;</span>
                            <p class="mt-1 text-sm text-gray-600">{{ __('Capture a purchase, VAT and payment account.') }}</p>
                        </a>
                    @endif

                    @if ($can(\App\Support\Permissions::CREATE_JOURNALS))
                        <a href="{{ route('journal-entries.create') }}" class="block rounded-lg bg-white p-5 shadow-sm ring-1 ring-gray-200 transition hover:ring-indigo-300">
                            <span class="text-sm font-semibold text-indigo-700">{{ __('New journal') }} &rarr;</span>
                            <p class="mt-1 text-sm text-gray-600">{{ __('Post a balanced manual journal.') }}</p>
                        </a>
                    @endif

                    @if ($can(\App\Support\Permissions::VIEW_BANK))
                        <a href="{{ route('bank.index') }}" class="block rounded-lg bg-white p-5 shadow-sm ring-1 ring-gray-200 transition hover:ring-indigo-300">
                            <span class="text-sm font-semibold text-indigo-700">{{ __('Bank book') }} &rarr;</span>
                            <p class="mt-1 text-sm text-gray-600">{{ __('Import statements and reconcile transactions.') }}</p>
                        </a>
                    @endif

                    @if ($can(\App\Support\Permissions::VIEW_REPORTS))
                        <a href="{{ route('reports.index') }}" class="block rounded-lg bg-white p-5 shadow-sm ring-1 ring-gray-200 transition hover:ring-indigo-300">
                            <span class="text-sm font-semibold text-indigo-700">{{ __('View reports') }} &rarr;</span>
                            <p class="mt-1 text-sm text-gray-600">{{ __('Trial balance, profit, balance sheet and VAT.') }}</p>
                        </a>
                    @endif

                    @if ($can(\App\Support\Permissions::MANAGE_CHART_OF_ACCOUNTS))
                        <a href="{{ route('chart-of-accounts.index') }}" class="block rounded-lg bg-white p-5 shadow-sm ring-1 ring-gray-200 transition hover:ring-indigo-300">
                            <span class="text-sm font-semibold text-indigo-700">{{ __('Manage chart of accounts') }} &rarr;</span>
                            <p class="mt-1 text-sm text-gray-600">{{ __('Maintain your account structure.') }}</p>
                        </a>
                    @endif
                </div>
            </section>

            <div class="grid gap-4 lg:grid-cols-2">
                <section class="rounded-xl bg-white shadow-sm ring-1 ring-gray-200" aria-labelledby="recent-invoices-heading">
                    <div class="flex items-center justify-between border-b border-gray-200 px-6 py-4">
                        <h3 id="recent-invoices-heading" class="text-base font-semibold text-gray-900">{{ __('Recent invoices') }}</h3>
                        @if ($can(\App\Support\Permissions::VIEW_INVOICES))
                            <a href="{{ route('invoices.index') }}" class="text-sm text-indigo-600 hover:text-indigo-500">{{ __('View all') }}</a>
                        @endif
                    </div>
                    <div class="divide-y divide-gray-100">
                        @forelse ($recentInvoices as $invoice)
                            <a href="{{ route('invoices.show', $invoice) }}" class="flex items-center justify-between px-6 py-3 hover:bg-gray-50/70">
                                <div>
                                    <p class="text-sm font-medium text-gray-900">{{ $invoice->number }} &middot; {{ $invoice->customer_name }}</p>
                                    <p class="text-xs text-gray-500">{{ \App\Models\Setting::formatDate($invoice->date) }} &middot; {{ ucfirst($invoice->status) }}</p>
                                </div>
                                <p class="text-sm font-semibold text-gray-900">{{ \App\Models\Setting::formatMoney($invoice->gross, $invoice->currency) }}</p>
                            </a>
                        @empty
                            <p class="px-6 py-8 text-center text-sm text-gray-500">{{ __('No invoices yet.') }}</p>
                        @endforelse
                    </div>
                </section>

                <section class="rounded-xl bg-white shadow-sm ring-1 ring-gray-200" aria-labelledby="recent-journals-heading">
                    <div class="flex items-center justify-between border-b border-gray-200 px-6 py-4">
                        <h3 id="recent-journals-heading" class="text-base font-semibold text-gray-900">{{ __('Recent journals') }}</h3>
                        @if ($can(\App\Support\Permissions::VIEW_JOURNALS))
                            <a href="{{ route('journal-entries.index') }}" class="text-sm text-indigo-600 hover:text-indigo-500">{{ __('View all') }}</a>
                        @endif
                    </div>
                    <div class="divide-y divide-gray-100">
                        @forelse ($recentJournals as $journal)
                            <a href="{{ route('journal-entries.show', $journal) }}" class="flex items-center justify-between px-6 py-3 hover:bg-gray-50/70">
                                <div>
                                    <p class="text-sm font-medium text-gray-900">#{{ $journal->id }} &middot; {{ $journal->description }}</p>
                                    <p class="text-xs text-gray-500">{{ \App\Models\Setting::formatDate($journal->date) }} &middot; {{ ucfirst($journal->kind) }}</p>
                                </div>
                                <p class="text-sm font-semibold text-gray-900">{{ \App\Models\Setting::formatMoney($journal->totalDebit()) }}</p>
                            </a>
                        @empty
                            <p class="px-6 py-8 text-center text-sm text-gray-500">{{ __('No journals posted yet.') }}</p>
                        @endforelse
                    </div>
                </section>
            </div>
        </div>
    </div>
</x-app-layout>
