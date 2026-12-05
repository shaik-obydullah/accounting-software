<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Trial Balance') }}</h2>
            <p class="text-sm text-gray-500">{{ __('As at') }} {{ \App\Models\Setting::formatDate(\Illuminate\Support\Carbon::parse($asOf)) }}</p>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="w-full space-y-4 px-3 sm:px-5 lg:px-6">
            @include('reports._nav')

            <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-200">
                <form method="GET" class="flex flex-wrap items-end gap-3">
                    <div>
                        <x-input-label for="as_of" :value="__('As at')" />
                        <x-text-input id="as_of" name="as_of" type="date" class="mt-2 block" :value="$asOf" />
                    </div>
                    <button class="inline-flex h-9 items-center rounded-md bg-gray-800 px-3 text-xs font-semibold uppercase tracking-widest text-white hover:bg-gray-700">{{ __('Run') }}</button>
                </form>
            </div>

            @php($balanced = bccomp($debitTotal, $creditTotal, 2) === 0)

            <div class="rounded-xl bg-white shadow-sm ring-1 ring-gray-200">
                <div class="flex items-center justify-between border-b border-gray-200 px-6 py-4">
                    <h3 class="text-base font-semibold text-gray-900">{{ __('All accounts') }}</h3>
                    <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium {{ $balanced ? 'bg-green-50 text-green-700' : 'bg-red-50 text-red-700' }}">
                        {{ $balanced ? __('Balanced') : __('Out of balance') }}
                    </span>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Code') }}</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Account') }}</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Type') }}</th>
                                <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Debit') }}</th>
                                <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Credit') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($rows as $row)
                                <tr class="hover:bg-gray-50/70">
                                    <td class="whitespace-nowrap px-6 py-3 text-sm text-gray-600">{{ $row['account']->code }}</td>
                                    <td class="px-6 py-3 text-sm text-gray-900">
                                        <a href="{{ route('reports.general-ledger', ['account_id' => $row['account']->id, 'from' => '1970-01-01', 'to' => $asOf]) }}" class="hover:text-indigo-600">{{ $row['account']->name }}</a>
                                        @unless ($row['account']->is_active)
                                            <span class="ml-1 inline-flex rounded-full bg-gray-100 px-2 py-0.5 text-xs text-gray-600">{{ __('archived') }}</span>
                                        @endunless
                                    </td>
                                    <td class="px-6 py-3 text-sm text-gray-600">{{ $row['account']->type }}</td>
                                    <td class="px-6 py-3 text-right text-sm text-gray-900">{{ bccomp($row['debit'], '0.00', 2) === 0 ? '' : \App\Models\Setting::formatMoney($row['debit']) }}</td>
                                    <td class="px-6 py-3 text-right text-sm text-gray-900">{{ bccomp($row['credit'], '0.00', 2) === 0 ? '' : \App\Models\Setting::formatMoney($row['credit']) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-6 py-12 text-center text-sm text-gray-500">{{ __('No posted activity at this date.') }}</td></tr>
                            @endforelse
                        </tbody>
                        <tfoot class="bg-gray-50">
                            <tr>
                                <td colspan="3" class="px-6 py-3 text-right text-sm font-semibold text-gray-700">{{ __('Totals') }}</td>
                                <td class="px-6 py-3 text-right text-sm font-semibold text-gray-900">{{ \App\Models\Setting::formatMoney($debitTotal) }}</td>
                                <td class="px-6 py-3 text-right text-sm font-semibold text-gray-900">{{ \App\Models\Setting::formatMoney($creditTotal) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
