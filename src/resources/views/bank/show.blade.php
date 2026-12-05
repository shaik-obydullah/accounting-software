<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $bankAccount->name }}</h2>
                <p class="mt-1 text-sm text-gray-500">{{ $bankAccount->account?->code }} - {{ $bankAccount->account?->name }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('bank.index') }}" class="inline-flex items-center rounded-md border border-gray-300 bg-white px-3 py-2 text-xs font-semibold uppercase tracking-widest text-gray-700 hover:bg-gray-50">{{ __('Back') }}</a>
                @can(\App\Support\Permissions::MANAGE_BANK)
                    <a href="{{ route('bank.transactions.create', $bankAccount) }}" class="inline-flex items-center rounded-md bg-indigo-600 px-3 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-indigo-500">{{ __('Record transaction') }}</a>
                @endcan
            </div>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="w-full space-y-6 px-3 sm:px-5 lg:px-6">
            @if (session('status'))
                <div class="rounded-md bg-green-50 p-4 text-sm text-green-700">
                    {{ __(ucfirst(str_replace('-', ' ', session('status'))).'.') }}
                    @if (session('matched_count') !== null)
                        {{ __(':count line(s) matched automatically.', ['count' => session('matched_count')]) }}
                    @endif
                    @if (session('import_result'))
                        {{ __('Imported :imported line(s); :duplicates duplicate(s) skipped; :errors error(s).', [
                            'imported' => session('import_result')['imported'],
                            'duplicates' => session('import_result')['duplicates'],
                            'errors' => count(session('import_result')['errors']),
                        ]) }}
                    @endif
                </div>
            @endif

            @if (session('import_result') && count(session('import_result')['errors']))
                <div class="rounded-md bg-amber-50 p-4 text-sm text-amber-800">
                    <ul class="list-disc space-y-1 pl-5">
                        @foreach (session('import_result')['errors'] as $error)<li>{{ $error }}</li>@endforeach
                    </ul>
                </div>
            @endif

            @if ($errors->any())
                <div class="rounded-md bg-red-50 p-4 text-sm text-red-700">
                    <ul class="list-disc space-y-1 pl-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                </div>
            @endif

            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
                <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-200">
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Book balance') }}</p>
                    <p class="mt-1 text-xl font-semibold">{{ \App\Models\Setting::formatMoney($summary['book_balance']) }}</p>
                </div>
                <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-200">
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Statement total') }}</p>
                    <p class="mt-1 text-xl font-semibold">{{ \App\Models\Setting::formatMoney($summary['statement_balance']) }}</p>
                </div>
                <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-200">
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Reconciled') }}</p>
                    <p class="mt-1 text-xl font-semibold">{{ $summary['reconciled_transactions'] }}</p>
                </div>
                <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-200">
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Unreconciled') }}</p>
                    <p class="mt-1 text-xl font-semibold">{{ $summary['unreconciled_transactions'] }}</p>
                </div>
                <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-200">
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Statement lines unmatched') }}</p>
                    <p class="mt-1 text-xl font-semibold">{{ $summary['unmatched_lines'] }}</p>
                </div>
            </div>

            @can(\App\Support\Permissions::RECONCILE_BANK)
                <div class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-200">
                    <h3 class="text-base font-semibold text-gray-900">{{ __('Import statement') }}</h3>
                    <p class="mt-1 text-sm text-gray-500">{{ __('CSV headers: date, description, amount (signed) and optional reference. Credit/debit columns are also supported. Duplicate lines are skipped by content hash.') }}</p>
                    <div class="mt-4 flex flex-col gap-3 sm:flex-row sm:items-end">
                        <form method="POST" action="{{ route('bank.import', $bankAccount) }}" enctype="multipart/form-data" class="flex flex-col gap-3 sm:flex-row sm:items-end">
                            @csrf
                            <div>
                                <x-input-label for="statement" :value="__('CSV file')" />
                                <input id="statement" name="statement" type="file" accept=".csv,.txt" class="mt-2 block rounded-md border border-gray-300 bg-white px-3 py-2 text-sm" required>
                            </div>
                            <x-primary-button>{{ __('Import') }}</x-primary-button>
                        </form>

                        <form method="POST" action="{{ route('bank.auto-match', $bankAccount) }}">
                            @csrf
                            <button class="inline-flex h-9 items-center rounded-md border border-gray-300 bg-white px-3 text-xs font-semibold uppercase tracking-widest text-gray-700 hover:bg-gray-50">{{ __('Auto-match exact amounts') }}</button>
                        </form>
                    </div>
                </div>
            @endcan

            <div class="rounded-xl bg-white shadow-sm ring-1 ring-gray-200">
                <div class="border-b border-gray-200 px-6 py-4">
                    <h3 class="text-base font-semibold text-gray-900">{{ __('Statement lines') }}</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Date') }}</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Description') }}</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Reference') }}</th>
                                <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Amount') }}</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Reconciliation') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($statementLines as $line)
                                <tr class="hover:bg-gray-50/70">
                                    <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-600">{{ \App\Models\Setting::formatDate($line->date) }}</td>
                                    <td class="px-6 py-4 text-sm text-gray-900">{{ $line->description ?: '—' }}</td>
                                    <td class="px-6 py-4 text-sm text-gray-600">{{ $line->reference ?: '—' }}</td>
                                    <td class="whitespace-nowrap px-6 py-4 text-right text-sm font-medium {{ (float) $line->amount < 0 ? 'text-red-700' : 'text-green-700' }}">{{ \App\Models\Setting::formatMoney($line->amount) }}</td>
                                    <td class="px-6 py-4 text-sm">
                                        @if ($line->reconciled)
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span class="inline-flex rounded-full bg-green-50 px-2 py-0.5 text-xs font-medium text-green-700">{{ __('Matched') }}</span>
                                                @if ($line->matchedTransaction)
                                                    <span class="text-xs text-gray-500">{{ $line->matchedTransaction->description }}</span>
                                                @endif
                                                @can(\App\Support\Permissions::RECONCILE_BANK)
                                                    <form method="POST" action="{{ route('bank.unmatch', [$bankAccount, $line]) }}">
                                                        @csrf
                                                        <button class="text-xs font-semibold text-red-600 hover:text-red-500">{{ __('Unmatch') }}</button>
                                                    </form>
                                                @endcan
                                            </div>
                                        @else
                                            @can(\App\Support\Permissions::RECONCILE_BANK)
                                                <form method="POST" action="{{ route('bank.match', $bankAccount) }}" class="flex flex-wrap items-center gap-2">
                                                    @csrf
                                                    <input type="hidden" name="statement_line_id" value="{{ $line->id }}">
                                                    <select name="bank_transaction_id" class="rounded-md border-gray-300 text-xs shadow-sm" required>
                                                        <option value="">{{ __('Select transaction') }}</option>
                                                        @foreach ($unmatchedTransactions as $transaction)
                                                            <option value="{{ $transaction->id }}">
                                                                {{ \App\Models\Setting::formatDate($transaction->date) }} &middot; {{ $transaction->description }} &middot; {{ $transaction->signedAmount() }}
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                    <button class="rounded-md border border-gray-300 bg-white px-2 py-1 text-xs font-semibold text-gray-700 hover:bg-gray-50">{{ __('Match') }}</button>
                                                </form>
                                            @else
                                                <span class="inline-flex rounded-full bg-amber-50 px-2 py-0.5 text-xs font-medium text-amber-700">{{ __('Unmatched') }}</span>
                                            @endcan
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-6 py-12 text-center text-sm text-gray-500">{{ __('No statement lines imported yet.') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-gray-200 px-6 py-4">{{ $statementLines->links() }}</div>
            </div>

            <div class="rounded-xl bg-white shadow-sm ring-1 ring-gray-200">
                <div class="border-b border-gray-200 px-6 py-4">
                    <h3 class="text-base font-semibold text-gray-900">{{ __('Recorded transactions') }}</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Date') }}</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Description') }}</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Contra account') }}</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Type') }}</th>
                                <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Amount') }}</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Reconciled') }}</th>
                                <th class="px-6 py-3"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($transactions as $transaction)
                                <tr class="hover:bg-gray-50/70">
                                    <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-600">{{ \App\Models\Setting::formatDate($transaction->date) }}</td>
                                    <td class="px-6 py-4 text-sm text-gray-900">{{ $transaction->description }}</td>
                                    <td class="px-6 py-4 text-sm text-gray-600">{{ $transaction->contraAccount?->code }} - {{ $transaction->contraAccount?->name }}</td>
                                    <td class="px-6 py-4 text-sm text-gray-600">{{ ucfirst($transaction->direction) }}</td>
                                    <td class="whitespace-nowrap px-6 py-4 text-right text-sm font-medium {{ $transaction->direction === 'payment' ? 'text-red-700' : 'text-green-700' }}">{{ \App\Models\Setting::formatMoney($transaction->amount) }}</td>
                                    <td class="px-6 py-4 text-sm">
                                        <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium {{ $transaction->reconciled ? 'bg-green-50 text-green-700' : 'bg-amber-50 text-amber-700' }}">{{ $transaction->reconciled ? __('Yes') : __('No') }}</span>
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-4 text-right text-sm">
                                        @if ($transaction->journal_entry_id)
                                            <a href="{{ route('journal-entries.show', $transaction->journal_entry_id) }}" class="text-indigo-600 hover:text-indigo-500">{{ __('Journal') }}</a>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="px-6 py-12 text-center text-sm text-gray-500">{{ __('No transactions recorded yet.') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-gray-200 px-6 py-4">{{ $transactions->links() }}</div>
            </div>
        </div>
    </div>
</x-app-layout>
