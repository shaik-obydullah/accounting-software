<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Expenses') }}</h2>
            @can(\App\Support\Permissions::CREATE_EXPENSES)
                <a href="{{ route('expenses.create') }}" class="inline-flex items-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">{{ __('Record Expense') }}</a>
            @endcan
        </div>
    </x-slot>

    <div class="py-6">
        <div class="w-full space-y-4 px-3 sm:px-5 lg:px-6">
            @if (session('status'))
                <div class="rounded-md bg-green-50 p-4 text-sm text-green-700">{{ __(ucfirst(str_replace('-', ' ', session('status'))).'.') }}</div>
            @endif

            <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-200 sm:w-72">
                <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Total recorded') }}</p>
                <p class="mt-1 text-2xl font-semibold text-gray-900">{{ \App\Models\Setting::formatMoney($total) }}</p>
            </div>

            <div class="rounded-xl bg-white shadow-sm ring-1 ring-gray-200">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Date') }}</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Reference') }}</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Vendor') }}</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Category') }}</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Paid from') }}</th>
                                <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Net') }}</th>
                                <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">{{ \App\Models\Setting::taxLabel() }}</th>
                                <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Gross') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($expenses as $expense)
                                <tr class="hover:bg-gray-50/70">
                                    <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-600">{{ \App\Models\Setting::formatDate($expense->date) }}</td>
                                    <td class="whitespace-nowrap px-6 py-4 text-sm font-medium text-gray-900">{{ $expense->reference }}</td>
                                    <td class="px-6 py-4 text-sm text-gray-600">{{ $expense->vendor }}</td>
                                    <td class="px-6 py-4 text-sm text-gray-600">{{ $expense->categoryAccount?->code }} - {{ $expense->categoryAccount?->name }}</td>
                                    <td class="px-6 py-4 text-sm text-gray-600">{{ $expense->paymentAccount?->code }} - {{ $expense->paymentAccount?->name }}</td>
                                    <td class="px-6 py-4 text-right text-sm text-gray-900">{{ \App\Models\Setting::formatMoney($expense->net) }}</td>
                                    <td class="px-6 py-4 text-right text-sm text-gray-900">
                                        {{ \App\Models\Setting::formatMoney($expense->tax) }}
                                        @unless ($expense->tax_recoverable)
                                            <span class="ml-1 inline-flex rounded-full bg-amber-50 px-2 py-0.5 text-xs font-medium text-amber-700">{{ __('non-recoverable') }}</span>
                                        @endunless
                                    </td>
                                    <td class="px-6 py-4 text-right text-sm font-medium text-gray-900">{{ \App\Models\Setting::formatMoney($expense->gross) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="8" class="px-6 py-12 text-center text-sm text-gray-500">{{ __('No expenses recorded yet.') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-gray-200 px-6 py-4">{{ $expenses->links() }}</div>
            </div>
        </div>
    </div>
</x-app-layout>
