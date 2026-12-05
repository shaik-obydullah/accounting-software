<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('General Ledger') }}</h2>
    </x-slot>

    <div class="py-6">
        <div class="w-full space-y-4 px-3 sm:px-5 lg:px-6">
            @include('reports._nav')

            <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-200">
                <form method="GET" class="flex flex-wrap items-end gap-3">
                    <div class="min-w-64">
                        <x-input-label for="account_id" :value="__('Account')" />
                        <select id="account_id" name="account_id" class="mt-2 block w-full rounded-md border-gray-300 text-sm shadow-sm">
                            @foreach ($accounts as $account)
                                <option value="{{ $account->id }}" @selected($ledger && (int) $ledger['account']->id === (int) $account->id)>{{ $account->code }} - {{ $account->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div><x-input-label for="from" :value="__('From')" /><x-text-input id="from" name="from" type="date" class="mt-2 block" :value="$from" /></div>
                    <div><x-input-label for="to" :value="__('To')" /><x-text-input id="to" name="to" type="date" class="mt-2 block" :value="$to" /></div>
                    <button class="inline-flex h-9 items-center rounded-md bg-gray-800 px-3 text-xs font-semibold uppercase tracking-widest text-white hover:bg-gray-700">{{ __('Run') }}</button>
                </form>
            </div>

            @if ($ledger)
                <div class="grid gap-4 sm:grid-cols-3">
                    <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-200"><p class="text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Opening balance') }}</p><p class="mt-1 text-xl font-semibold">{{ \App\Models\Setting::formatMoney($ledger['opening']) }}</p></div>
                    <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-200"><p class="text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Closing balance') }}</p><p class="mt-1 text-xl font-semibold">{{ \App\Models\Setting::formatMoney($ledger['closing']) }}</p></div>
                    <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-200"><p class="text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Account') }}</p><p class="mt-1 text-sm text-gray-700">{{ $ledger['account']->code }} - {{ $ledger['account']->name }}</p><p class="text-xs text-gray-500">{{ $ledger['account']->type }} &middot; {{ $ledger['account']->reportGroup() }}</p></div>
                </div>

                <div class="rounded-xl bg-white shadow-sm ring-1 ring-gray-200">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Date') }}</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Journal') }}</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Description') }}</th>
                                    <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Debit') }}</th>
                                    <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Credit') }}</th>
                                    <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Balance') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @forelse ($ledger['rows'] as $row)
                                    <tr class="hover:bg-gray-50/70">
                                        <td class="whitespace-nowrap px-6 py-3 text-sm text-gray-600">{{ \App\Models\Setting::formatDate($row['line']->entry->date) }}</td>
                                        <td class="px-6 py-3 text-sm"><a href="{{ route('journal-entries.show', $row['line']->entry) }}" class="text-indigo-600 hover:text-indigo-500">#{{ $row['line']->journal_entry_id }}</a></td>
                                        <td class="px-6 py-3 text-sm text-gray-900">{{ $row['line']->description ?: $row['line']->entry->description }}</td>
                                        <td class="px-6 py-3 text-right text-sm text-gray-900">{{ bccomp((string) $row['line']->debit, '0', 2) === 1 ? \App\Models\Setting::formatMoney($row['line']->debit) : '' }}</td>
                                        <td class="px-6 py-3 text-right text-sm text-gray-900">{{ bccomp((string) $row['line']->credit, '0', 2) === 1 ? \App\Models\Setting::formatMoney($row['line']->credit) : '' }}</td>
                                        <td class="px-6 py-3 text-right text-sm font-medium text-gray-900">{{ \App\Models\Setting::formatMoney($row['balance']) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="px-6 py-12 text-center text-sm text-gray-500">{{ __('No movements in this period.') }}</td></tr>
                                @endforelse
                            </tbody>
                            <tfoot class="bg-gray-50">
                                <tr>
                                    <td colspan="3" class="px-6 py-3 text-right text-sm font-semibold text-gray-700">{{ __('Totals') }}</td>
                                    <td class="px-6 py-3 text-right text-sm font-semibold">{{ \App\Models\Setting::formatMoney($ledger['debit_total']) }}</td>
                                    <td class="px-6 py-3 text-right text-sm font-semibold">{{ \App\Models\Setting::formatMoney($ledger['credit_total']) }}</td>
                                    <td class="px-6 py-3 text-right text-sm font-semibold">{{ \App\Models\Setting::formatMoney($ledger['closing']) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
