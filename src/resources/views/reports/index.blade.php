<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Reports') }}</h2>
    </x-slot>

    <div class="py-6">
        <div class="w-full space-y-6 px-3 sm:px-5 lg:px-6">
            @include('reports._nav')

            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-200">
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Revenue this month') }}</p>
                    <p class="mt-1 text-2xl font-semibold text-gray-900">{{ \App\Models\Setting::formatMoney($revenue) }}</p>
                </div>
                <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-200">
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Expenses this month') }}</p>
                    <p class="mt-1 text-2xl font-semibold text-gray-900">{{ \App\Models\Setting::formatMoney($expenses) }}</p>
                </div>
                <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-200">
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Net profit this month') }}</p>
                    <p class="mt-1 text-2xl font-semibold text-gray-900">{{ \App\Models\Setting::formatMoney($netProfit) }}</p>
                </div>
                <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-200">
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Outstanding invoices') }}</p>
                    <p class="mt-1 text-2xl font-semibold text-gray-900">{{ \App\Models\Setting::formatMoney($outstanding) }}</p>
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <a href="{{ route('reports.trial-balance') }}" class="block rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-200 transition hover:ring-indigo-300">
                    <h3 class="text-base font-semibold text-gray-900">{{ __('Trial Balance') }}</h3>
                    <p class="mt-1 text-sm text-gray-600">{{ __('All account balances at a date, proving debits equal credits.') }}</p>
                </a>
                <a href="{{ route('reports.income-statement') }}" class="block rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-200 transition hover:ring-indigo-300">
                    <h3 class="text-base font-semibold text-gray-900">{{ __('Income Statement') }}</h3>
                    <p class="mt-1 text-sm text-gray-600">{{ __('Revenue less cost of sales and operating expenses.') }}</p>
                </a>
                <a href="{{ route('reports.balance-sheet') }}" class="block rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-200 transition hover:ring-indigo-300">
                    <h3 class="text-base font-semibold text-gray-900">{{ __('Balance Sheet') }}</h3>
                    <p class="mt-1 text-sm text-gray-600">{{ __('Assets, liabilities and equity with derived earnings.') }}</p>
                </a>
                <a href="{{ route('reports.cash-flow') }}" class="block rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-200 transition hover:ring-indigo-300">
                    <h3 class="text-base font-semibold text-gray-900">{{ __('Cash Flow Statement') }}</h3>
                    <p class="mt-1 text-sm text-gray-600">{{ __('Opening cash plus classified movement to closing cash.') }}</p>
                </a>
                <a href="{{ route('reports.general-ledger') }}" class="block rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-200 transition hover:ring-indigo-300">
                    <h3 class="text-base font-semibold text-gray-900">{{ __('General Ledger') }}</h3>
                    <p class="mt-1 text-sm text-gray-600">{{ __('Drill down from accounts to posted lines and journals.') }}</p>
                </a>
                <a href="{{ route('reports.vat') }}" class="block rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-200 transition hover:ring-indigo-300">
                    <h3 class="text-base font-semibold text-gray-900">{{ \App\Models\Setting::taxLabel() }} {{ __('Return') }}</h3>
                    <p class="mt-1 text-sm text-gray-600">{{ __('Output and input :tax control balances for a period.', ['tax' => \App\Models\Setting::taxLabel()]) }}</p>
                </a>
            </div>
        </div>
    </div>
</x-app-layout>
