<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Cash Flow Statement') }}</h2>
            <p class="text-sm text-gray-500">{{ __('For the period') }} {{ $from }} &ndash; {{ $to }}</p>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="w-full space-y-4 px-3 sm:px-5 lg:px-6">
            @include('reports._nav')

            <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-200">
                <form method="GET" class="flex flex-wrap items-end gap-3">
                    <div><x-input-label for="from" :value="__('From')" /><x-text-input id="from" name="from" type="date" class="mt-2 block" :value="$from" /></div>
                    <div><x-input-label for="to" :value="__('To')" /><x-text-input id="to" name="to" type="date" class="mt-2 block" :value="$to" /></div>
                    <button class="inline-flex h-9 items-center rounded-md bg-gray-800 px-3 text-xs font-semibold uppercase tracking-widest text-white hover:bg-gray-700">{{ __('Run') }}</button>
                </form>
            </div>

            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-200"><p class="text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Opening cash') }}</p><p class="mt-1 text-xl font-semibold">{{ \App\Models\Setting::formatMoney($flow['opening']) }}</p></div>
                <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-200"><p class="text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Net movement') }}</p><p class="mt-1 text-xl font-semibold">{{ \App\Models\Setting::formatMoney($flow['movement']) }}</p></div>
                <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-200"><p class="text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Closing cash') }}</p><p class="mt-1 text-xl font-semibold">{{ \App\Models\Setting::formatMoney($flow['closing']) }}</p></div>
                <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-200"><p class="text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Cash accounts') }}</p><p class="mt-1 text-sm text-gray-600">{{ __('Bank, cash and clearing ledgers') }}</p></div>
            </div>

            <div class="rounded-xl bg-white shadow-sm ring-1 ring-gray-200">
                <div class="divide-y divide-gray-100">
                    <div class="flex justify-between p-5 text-sm"><span class="text-gray-700">{{ __('Operating activities') }}</span><span class="font-semibold">{{ \App\Models\Setting::formatMoney($flow['operating']) }}</span></div>
                    <div class="flex justify-between p-5 text-sm"><span class="text-gray-700">{{ __('Investing activities') }}</span><span class="font-semibold">{{ \App\Models\Setting::formatMoney($flow['investing']) }}</span></div>
                    <div class="flex justify-between p-5 text-sm"><span class="text-gray-700">{{ __('Financing activities') }}</span><span class="font-semibold">{{ \App\Models\Setting::formatMoney($flow['financing']) }}</span></div>
                    <div class="flex justify-between bg-gray-50 p-5 text-sm font-bold"><span>{{ __('Net movement') }}</span><span>{{ \App\Models\Setting::formatMoney($flow['movement']) }}</span></div>
                </div>
            </div>

            <div class="rounded-xl bg-white shadow-sm ring-1 ring-gray-200">
                <div class="border-b border-gray-200 px-6 py-4"><h3 class="text-base font-semibold text-gray-900">{{ __('Cash movements') }}</h3></div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Date') }}</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Journal') }}</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Classification') }}</th>
                                <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Cash effect') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($flow['lines'] as $line)
                                <tr>
                                    <td class="whitespace-nowrap px-6 py-3 text-sm text-gray-600">{{ $line['date'] }}</td>
                                    <td class="px-6 py-3 text-sm text-gray-900"><a href="{{ route('journal-entries.show', $line['journal']) }}" class="hover:text-indigo-600">#{{ $line['journal']->id }} {{ $line['description'] }}</a></td>
                                    <td class="px-6 py-3 text-sm text-gray-600">{{ $line['classification'] }}</td>
                                    <td class="px-6 py-3 text-right text-sm text-gray-900">{{ \App\Models\Setting::formatMoney($line['amount']) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="px-6 py-12 text-center text-sm text-gray-500">{{ __('No cash movements in this period.') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
