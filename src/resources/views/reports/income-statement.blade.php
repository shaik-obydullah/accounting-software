<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Income Statement') }}</h2>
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

            @php
                $revenue = $statement[\App\Models\Account::GROUP_REVENUE];
                $cogs = $statement[\App\Models\Account::GROUP_COST_OF_SALES];
                $opex = $statement[\App\Models\Account::GROUP_OPERATING_EXPENSES];
                $grossProfit = bcsub($revenue['total'], $cogs['total'], 2);
            @endphp

            <div class="rounded-xl bg-white shadow-sm ring-1 ring-gray-200">
                <div class="divide-y divide-gray-100">
                    <section class="p-6">
                        <h3 class="text-sm font-semibold uppercase tracking-wider text-gray-500">{{ __('Revenue') }}</h3>
                        @foreach ($revenue['accounts'] as $line)
                            <div class="mt-2 flex justify-between text-sm"><span class="text-gray-700">{{ $line['account']->code }} - {{ $line['account']->name }}</span><span>{{ \App\Models\Setting::formatMoney($line['amount']) }}</span></div>
                        @endforeach
                        <div class="mt-3 flex justify-between border-t border-gray-200 pt-2 text-sm font-semibold"><span>{{ __('Total revenue') }}</span><span>{{ \App\Models\Setting::formatMoney($revenue['total']) }}</span></div>
                    </section>

                    <section class="p-6">
                        <h3 class="text-sm font-semibold uppercase tracking-wider text-gray-500">{{ __('Cost of Sales') }}</h3>
                        @foreach ($cogs['accounts'] as $line)
                            <div class="mt-2 flex justify-between text-sm"><span class="text-gray-700">{{ $line['account']->code }} - {{ $line['account']->name }}</span><span>{{ \App\Models\Setting::formatMoney($line['amount']) }}</span></div>
                        @endforeach
                        <div class="mt-3 flex justify-between border-t border-gray-200 pt-2 text-sm font-semibold"><span>{{ __('Total cost of sales') }}</span><span>{{ \App\Models\Setting::formatMoney($cogs['total']) }}</span></div>
                        <div class="mt-4 flex justify-between rounded-lg bg-gray-50 px-3 py-2 text-sm font-bold"><span>{{ __('Gross profit') }}</span><span>{{ \App\Models\Setting::formatMoney($grossProfit) }}</span></div>
                    </section>

                    <section class="p-6">
                        <h3 class="text-sm font-semibold uppercase tracking-wider text-gray-500">{{ __('Operating Expenses') }}</h3>
                        @foreach ($opex['accounts'] as $line)
                            <div class="mt-2 flex justify-between text-sm"><span class="text-gray-700">{{ $line['account']->code }} - {{ $line['account']->name }}</span><span>{{ \App\Models\Setting::formatMoney($line['amount']) }}</span></div>
                        @endforeach
                        <div class="mt-3 flex justify-between border-t border-gray-200 pt-2 text-sm font-semibold"><span>{{ __('Total operating expenses') }}</span><span>{{ \App\Models\Setting::formatMoney($opex['total']) }}</span></div>
                    </section>

                    <section class="flex items-center justify-between bg-indigo-50 p-6">
                        <h3 class="text-base font-semibold text-indigo-900">{{ __('Net profit') }}</h3>
                        <p class="text-2xl font-bold text-indigo-900">{{ \App\Models\Setting::formatMoney($netProfit) }}</p>
                    </section>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
