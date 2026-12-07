<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Sales Invoices') }}</h2>
            @can(\App\Support\Permissions::CREATE_INVOICES)
                <a href="{{ route('invoices.create') }}" class="inline-flex items-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">
                    {{ __('New Invoice') }}
                </a>
            @endcan
        </div>
    </x-slot>

    <div class="py-6">
        <div class="w-full space-y-4 px-3 sm:px-5 lg:px-6">
            @if (session('status'))
                <div class="rounded-md bg-green-50 p-4 text-sm text-green-700">
                    {{ __(ucfirst(str_replace('-', ' ', session('status'))).'.') }}
                </div>
            @endif

            <div class="grid gap-4 sm:grid-cols-3">
                <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-200">
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Outstanding invoices') }}</p>
                    <p class="mt-1 text-2xl font-semibold text-gray-900">{{ \App\Models\Setting::formatMoney($outstanding) }}</p>
                </div>
                <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-200">
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Invoices on page') }}</p>
                    <p class="mt-1 text-2xl font-semibold text-gray-900">{{ $invoices->count() }}</p>
                </div>
                <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-200">
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Revenue is net of :tax', ['tax' => \App\Models\Setting::taxLabel()]) }}</p>
                    <p class="mt-1 text-sm text-gray-600">{{ __('Sales post to Accounts Receivable, Sales Revenue and Output :tax.', ['tax' => \App\Models\Setting::taxLabel()]) }}</p>
                </div>
            </div>

            <div class="rounded-xl bg-white shadow-sm ring-1 ring-gray-200">
                <div class="border-b border-gray-200 px-6 py-4">
                    <form method="GET" class="flex flex-col gap-3 sm:flex-row sm:items-end">
                        <div class="sm:w-64">
                            <x-input-label for="search" :value="__('Search')" />
                            <x-text-input id="search" name="search" type="text" class="mt-2 block w-full" :value="request('search')" placeholder="{{ __('Number or customer') }}" />
                        </div>
                        <div class="sm:w-44">
                            <x-input-label for="status" :value="__('Status')" />
                            <select id="status" name="status" class="mt-2 block w-full rounded-md border-gray-300 text-sm shadow-sm">
                                <option value="">{{ __('All') }}</option>
                                @foreach (['draft', 'posted', 'paid', 'void'] as $status)
                                    <option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <button class="inline-flex h-9 items-center rounded-md bg-gray-800 px-3 text-xs font-semibold uppercase tracking-widest text-white hover:bg-gray-700">{{ __('Filter') }}</button>
                    </form>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Number') }}</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Customer') }}</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Date') }}</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Status') }}</th>
                                <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Net') }}</th>
                                <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">{{ \App\Models\Setting::taxLabel() }}</th>
                                <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Gross') }}</th>
                                <th class="px-6 py-3"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 bg-white">
                            @forelse ($invoices as $invoice)
                                <tr class="hover:bg-gray-50/70">
                                    <td class="whitespace-nowrap px-6 py-4 text-sm font-medium text-gray-900">{{ $invoice->number }}</td>
                                    <td class="px-6 py-4 text-sm text-gray-600">{{ $invoice->customer_name }}</td>
                                    <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-600">{{ \App\Models\Setting::formatDate($invoice->date) }}</td>
                                    <td class="whitespace-nowrap px-6 py-4 text-sm">
                                        @php
                                            $badge = match ($invoice->status) {
                                                'posted' => 'bg-blue-50 text-blue-700',
                                                'paid' => 'bg-green-50 text-green-700',
                                                'void' => 'bg-red-50 text-red-700',
                                                default => 'bg-gray-100 text-gray-700',
                                            };
                                        @endphp
                                        <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium {{ $badge }}">{{ ucfirst($invoice->status) }}</span>
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-4 text-right text-sm text-gray-900">{{ \App\Models\Setting::formatMoney($invoice->net, $invoice->currency) }}</td>
                                    <td class="whitespace-nowrap px-6 py-4 text-right text-sm text-gray-900">{{ \App\Models\Setting::formatMoney($invoice->tax, $invoice->currency) }}</td>
                                    <td class="whitespace-nowrap px-6 py-4 text-right text-sm font-medium text-gray-900">{{ \App\Models\Setting::formatMoney($invoice->gross, $invoice->currency) }}</td>
                                    <td class="whitespace-nowrap px-6 py-4 text-right text-sm">
                                        <a href="{{ route('invoices.show', $invoice) }}" class="text-indigo-600 hover:text-indigo-500">{{ __('View') }}</a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="px-6 py-12 text-center text-sm text-gray-500">{{ __('No invoices yet.') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="border-t border-gray-200 px-6 py-4">{{ $invoices->links() }}</div>
            </div>
        </div>
    </div>
</x-app-layout>
