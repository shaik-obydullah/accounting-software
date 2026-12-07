<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $taxLabel }} {{ __('Return Preparation') }}</h2>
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

            <p class="max-w-3xl text-sm text-gray-600">{{ __('This prepares figures from the :tax control accounts. It does not submit a return to a tax authority or handle digital filing. Validate against current local guidance before filing.', ['tax' => $taxLabel]) }}</p>

            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-200"><p class="text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Output :tax (box 1)', ['tax' => $taxLabel]) }}</p><p class="mt-1 text-xl font-semibold">{{ \App\Models\Setting::formatMoney($summary['output_vat']) }}</p></div>
                <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-200"><p class="text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Input :tax (box 4)', ['tax' => $taxLabel]) }}</p><p class="mt-1 text-xl font-semibold">{{ \App\Models\Setting::formatMoney($summary['input_vat']) }}</p></div>
                <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-200"><p class="text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Net :tax payable / repayable', ['tax' => $taxLabel]) }}</p><p class="mt-1 text-xl font-semibold {{ (float) $summary['net'] >= 0 ? 'text-red-700' : 'text-green-700' }}">{{ \App\Models\Setting::formatMoney($summary['net']) }}</p></div>
                <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-200"><p class="text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Sales (ex :tax)', ['tax' => $taxLabel]) }}</p><p class="mt-1 text-xl font-semibold">{{ \App\Models\Setting::formatMoney($summary['sales']) }}</p></div>
            </div>

            <div class="rounded-xl bg-white shadow-sm ring-1 ring-gray-200">
                <div class="border-b border-gray-200 px-6 py-4"><h3 class="text-base font-semibold text-gray-900">{{ __('Return boxes') }}</h3></div>
                <table class="min-w-full divide-y divide-gray-200">
                    <tbody class="divide-y divide-gray-100">
                        <tr><td class="px-6 py-3 text-sm text-gray-600">{{ __('Box 1 - :tax due on sales', ['tax' => $taxLabel]) }}</td><td class="px-6 py-3 text-right text-sm font-medium">{{ \App\Models\Setting::formatMoney($summary['output_vat']) }}</td></tr>
                        <tr><td class="px-6 py-3 text-sm text-gray-600">{{ __('Box 4 - :tax reclaimed on purchases', ['tax' => $taxLabel]) }}</td><td class="px-6 py-3 text-right text-sm font-medium">{{ \App\Models\Setting::formatMoney($summary['input_vat']) }}</td></tr>
                        <tr><td class="px-6 py-3 text-sm text-gray-600">{{ __('Box 5 - Net :tax payable / repayable', ['tax' => $taxLabel]) }}</td><td class="px-6 py-3 text-right text-sm font-bold">{{ \App\Models\Setting::formatMoney($summary['net']) }}</td></tr>
                        <tr><td class="px-6 py-3 text-sm text-gray-600">{{ __('Box 6 - Total sales excluding :tax', ['tax' => $taxLabel]) }}</td><td class="px-6 py-3 text-right text-sm font-medium">{{ \App\Models\Setting::formatMoney($summary['sales']) }}</td></tr>
                        <tr><td class="px-6 py-3 text-sm text-gray-600">{{ __('Box 7 - Total purchases excluding :tax', ['tax' => $taxLabel]) }}</td><td class="px-6 py-3 text-right text-sm font-medium">{{ \App\Models\Setting::formatMoney($summary['purchases']) }}</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
