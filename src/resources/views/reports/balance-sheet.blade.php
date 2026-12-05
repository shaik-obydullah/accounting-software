<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Balance Sheet') }}</h2>
            <p class="text-sm text-gray-500">{{ __('As at') }} {{ $asOf }}</p>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="w-full space-y-4 px-3 sm:px-5 lg:px-6">
            @include('reports._nav')

            <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-200">
                <form method="GET" class="flex flex-wrap items-end gap-3">
                    <div><x-input-label for="as_of" :value="__('As at')" /><x-text-input id="as_of" name="as_of" type="date" class="mt-2 block" :value="$asOf" /></div>
                    <button class="inline-flex h-9 items-center rounded-md bg-gray-800 px-3 text-xs font-semibold uppercase tracking-widest text-white hover:bg-gray-700">{{ __('Run') }}</button>
                </form>
            </div>

            @php($balanced = bccomp($sheet['totals']['assets'], $sheet['totals']['liabilities_equity'], 2) === 0)

            <div class="grid gap-4 lg:grid-cols-2">
                <div class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-200">
                    <h3 class="text-base font-semibold text-gray-900">{{ __('Assets') }}</h3>
                    @foreach ($sheet['assets'] as $group => $lines)
                        <h4 class="mt-4 text-xs font-semibold uppercase tracking-wider text-gray-500">{{ $group }}</h4>
                        @foreach ($lines as $line)
                            <div class="mt-2 flex justify-between text-sm"><span class="text-gray-700">{{ $line['account']->code }} - {{ $line['account']->name }}</span><span>{{ \App\Models\Setting::formatMoney($line['amount']) }}</span></div>
                        @endforeach
                    @endforeach
                    <div class="mt-4 flex justify-between border-t border-gray-200 pt-2 text-sm font-bold"><span>{{ __('Total assets') }}</span><span>{{ \App\Models\Setting::formatMoney($sheet['totals']['assets']) }}</span></div>
                </div>

                <div class="space-y-4">
                    <div class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-200">
                        <h3 class="text-base font-semibold text-gray-900">{{ __('Liabilities') }}</h3>
                        @foreach ($sheet['liabilities'] as $group => $lines)
                            <h4 class="mt-4 text-xs font-semibold uppercase tracking-wider text-gray-500">{{ $group }}</h4>
                            @foreach ($lines as $line)
                                <div class="mt-2 flex justify-between text-sm"><span class="text-gray-700">{{ $line['account']->code }} - {{ $line['account']->name }}</span><span>{{ \App\Models\Setting::formatMoney($line['amount']) }}</span></div>
                            @endforeach
                        @endforeach
                        <div class="mt-4 flex justify-between border-t border-gray-200 pt-2 text-sm font-bold"><span>{{ __('Total liabilities') }}</span><span>{{ \App\Models\Setting::formatMoney($sheet['totals']['liabilities']) }}</span></div>
                    </div>

                    <div class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-200">
                        <h3 class="text-base font-semibold text-gray-900">{{ __('Equity') }}</h3>
                        @foreach ($sheet['equity'] as $group => $lines)
                            <h4 class="mt-4 text-xs font-semibold uppercase tracking-wider text-gray-500">{{ $group }}</h4>
                            @foreach ($lines as $line)
                                <div class="mt-2 flex justify-between text-sm"><span class="text-gray-700">{{ $line['account']->code }} - {{ $line['account']->name }}</span><span>{{ \App\Models\Setting::formatMoney($line['amount']) }}</span></div>
                            @endforeach
                        @endforeach
                        <div class="mt-4 flex justify-between border-t border-gray-200 pt-2 text-sm font-bold"><span>{{ __('Total equity') }}</span><span>{{ \App\Models\Setting::formatMoney($sheet['totals']['equity']) }}</span></div>
                    </div>
                </div>
            </div>

            <div class="rounded-xl p-5 shadow-sm ring-1 {{ $balanced ? 'bg-green-50 ring-green-200' : 'bg-red-50 ring-red-200' }}">
                <div class="flex flex-col gap-2 text-sm sm:flex-row sm:items-center sm:justify-between">
                    <span class="font-semibold {{ $balanced ? 'text-green-800' : 'text-red-800' }}">{{ $balanced ? __('Assets = Liabilities + Equity') : __('Balance sheet does not balance') }}</span>
                    <span class="{{ $balanced ? 'text-green-800' : 'text-red-800' }}">{{ \App\Models\Setting::formatMoney($sheet['totals']['assets']) }} = {{ \App\Models\Setting::formatMoney($sheet['totals']['liabilities_equity']) }}</span>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
