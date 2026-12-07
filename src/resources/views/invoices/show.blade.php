<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Invoice') }} {{ $invoice->number }}</h2>
                <p class="mt-1 text-sm text-gray-500">{{ $invoice->customer_name }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('invoices.index') }}" class="inline-flex items-center rounded-md border border-gray-300 bg-white px-3 py-2 text-xs font-semibold uppercase tracking-widest text-gray-700 hover:bg-gray-50">{{ __('Back') }}</a>

                @if ($invoice->status === \App\Models\Invoice::STATUS_DRAFT)
                    <form method="POST" action="{{ route('invoices.post', $invoice) }}">
                        @csrf
                        <button class="inline-flex items-center rounded-md bg-indigo-600 px-3 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-indigo-500">{{ __('Post to ledger') }}</button>
                    </form>
                @endif

                @if ($invoice->isPosted())
                    @can(\App\Support\Permissions::EDIT_INVOICES)
                        <form method="POST" action="{{ route('invoices.paid', $invoice) }}">
                            @csrf
                            <button class="inline-flex items-center rounded-md border border-green-300 bg-green-50 px-3 py-2 text-xs font-semibold uppercase tracking-widest text-green-700 hover:bg-green-100">{{ __('Mark paid') }}</button>
                        </form>
                        <form method="POST" action="{{ route('invoices.void', $invoice) }}" onsubmit="return confirm('{{ __('Void this invoice and post a reversing journal?') }}')">
                            @csrf
                            <button class="inline-flex items-center rounded-md border border-red-200 bg-white px-3 py-2 text-xs font-semibold uppercase tracking-widest text-red-700 hover:bg-red-50">{{ __('Void') }}</button>
                        </form>
                    @endcan
                @endif
            </div>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="w-full space-y-6 px-3 sm:px-5 lg:px-6">
            @if (session('status'))
                <div class="rounded-md bg-green-50 p-4 text-sm text-green-700">
                    {{ __(ucfirst(str_replace('-', ' ', session('status'))).'.') }}
                </div>
            @endif

            @php
                $badge = match ($invoice->status) {
                    'posted' => 'bg-blue-50 text-blue-700',
                    'paid' => 'bg-green-50 text-green-700',
                    'void' => 'bg-red-50 text-red-700',
                    default => 'bg-gray-100 text-gray-700',
                };
            @endphp

            <div class="grid gap-4 sm:grid-cols-4">
                <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-200 sm:col-span-2">
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Status') }}</p>
                    <p class="mt-2"><span class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium {{ $badge }}">{{ ucfirst($invoice->status) }}</span></p>
                    <dl class="mt-4 grid grid-cols-2 gap-3 text-sm">
                        <div><dt class="text-gray-500">{{ __('Invoice date') }}</dt><dd class="font-medium">{{ \App\Models\Setting::formatDate($invoice->date) }}</dd></div>
                        <div><dt class="text-gray-500">{{ __('Due date') }}</dt><dd class="font-medium">{{ $invoice->due_date ? \App\Models\Setting::formatDate($invoice->due_date) : '—' }}</dd></div>
                        <div><dt class="text-gray-500">{{ __('Channel') }}</dt><dd class="font-medium">{{ $invoice->channel }}</dd></div>
                        <div><dt class="text-gray-500">{{ __('External ID') }}</dt><dd class="font-medium">{{ $invoice->external_id ?: '—' }}</dd></div>
                    </dl>
                </div>
                <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-200">
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Net') }}</p>
                    <p class="mt-1 text-xl font-semibold">{{ \App\Models\Setting::formatMoney($invoice->net, $invoice->currency) }}</p>
                </div>
                <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-200">
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">{{ \App\Models\Setting::taxLabel() }}</p>
                    <p class="mt-1 text-xl font-semibold">{{ \App\Models\Setting::formatMoney($invoice->tax, $invoice->currency) }}</p>
                    <p class="mt-3 text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Gross') }}</p>
                    <p class="text-xl font-semibold">{{ \App\Models\Setting::formatMoney($invoice->gross, $invoice->currency) }}</p>
                </div>
            </div>

            <div class="rounded-xl bg-white shadow-sm ring-1 ring-gray-200">
                <div class="border-b border-gray-200 px-6 py-4"><h3 class="text-base font-semibold text-gray-900">{{ __('Invoice lines') }}</h3></div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Description') }}</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Account') }}</th>
                                <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Qty') }}</th>
                                <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Unit price') }}</th>
                                <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">{{ \App\Models\Setting::taxLabel() }} %</th>
                                <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Net') }}</th>
                                <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Tax') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($invoice->lines as $line)
                                <tr>
                                    <td class="px-6 py-4 text-sm text-gray-900">{{ $line->description }}</td>
                                    <td class="px-6 py-4 text-sm text-gray-600">{{ $line->account?->code }} - {{ $line->account?->name }}</td>
                                    <td class="px-6 py-4 text-right text-sm text-gray-600">{{ rtrim(rtrim((string) $line->quantity, '0'), '.') }}</td>
                                    <td class="px-6 py-4 text-right text-sm text-gray-600">{{ \App\Models\Setting::formatMoney($line->unit_price, $invoice->currency) }}</td>
                                    <td class="px-6 py-4 text-right text-sm text-gray-600">{{ rtrim(rtrim((string) $line->tax_rate, '0'), '.') }}%</td>
                                    <td class="px-6 py-4 text-right text-sm text-gray-900">{{ \App\Models\Setting::formatMoney($line->net, $invoice->currency) }}</td>
                                    <td class="px-6 py-4 text-right text-sm text-gray-900">{{ \App\Models\Setting::formatMoney($line->tax, $invoice->currency) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            @if ($invoice->journalEntry)
                <div class="rounded-xl bg-white shadow-sm ring-1 ring-gray-200">
                    <div class="border-b border-gray-200 px-6 py-4">
                        <h3 class="text-base font-semibold text-gray-900">{{ __('Posted journal') }}</h3>
                        <a href="{{ route('journal-entries.show', $invoice->journalEntry) }}" class="text-sm text-indigo-600 hover:text-indigo-500">{{ __('Journal #:id', ['id' => $invoice->journalEntry->id]) }} &rarr;</a>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Account') }}</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Description') }}</th>
                                    <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Debit') }}</th>
                                    <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Credit') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @foreach ($invoice->journalEntry->lines as $line)
                                    <tr>
                                        <td class="px-6 py-3 text-sm text-gray-700">{{ $line->account?->code }} - {{ $line->account?->name }}</td>
                                        <td class="px-6 py-3 text-sm text-gray-600">{{ $line->description }}</td>
                                        <td class="px-6 py-3 text-right text-sm text-gray-900">{{ bccomp((string) $line->debit, '0', 2) === 1 ? \App\Models\Setting::formatMoney($line->debit) : '' }}</td>
                                        <td class="px-6 py-3 text-right text-sm text-gray-900">{{ bccomp((string) $line->credit, '0', 2) === 1 ? \App\Models\Setting::formatMoney($line->credit) : '' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            @if ($invoice->notes)
                <div class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-200">
                    <h3 class="text-base font-semibold text-gray-900">{{ __('Notes') }}</h3>
                    <p class="mt-2 whitespace-pre-line text-sm text-gray-600">{{ $invoice->notes }}</p>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
