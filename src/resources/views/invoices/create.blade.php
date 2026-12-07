<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('New Sales Invoice') }}</h2>
    </x-slot>

    <div class="py-6">
        <div class="w-full px-3 sm:px-5 lg:px-6">
            @if ($errors->any())
                <div class="mb-4 rounded-md bg-red-50 p-4 text-sm text-red-700">
                    <ul class="list-disc space-y-1 pl-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @php
                $defaultLines = old('lines', [[
                    'description' => '',
                    'quantity' => 1,
                    'unit_price' => '',
                    'tax_rate' => $defaultTaxRate,
                    'account_id' => $incomeAccounts->first()?->id,
                ]]);
            @endphp

            <form method="POST" action="{{ route('invoices.store') }}" x-data="invoiceForm({{ \Illuminate\Support\Js::from($defaultLines) }}, {{ \Illuminate\Support\Js::from((float) $defaultTaxRate) }})">
                @csrf

                <div class="space-y-6">
                    <div class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-200">
                        <h3 class="text-base font-semibold text-gray-900">{{ __('Invoice details') }}</h3>
                        <div class="mt-4 grid gap-6 md:grid-cols-3">
                            <div>
                                <x-input-label for="number" :value="__('Invoice number')" />
                                <x-text-input id="number" name="number" type="text" class="mt-2 block w-full" :value="old('number', $nextNumber)" required />
                                <x-input-error :messages="$errors->get('number')" class="mt-2" />
                            </div>
                            <div>
                                <x-input-label for="customer_name" :value="__('Customer')" />
                                <x-text-input id="customer_name" name="customer_name" type="text" class="mt-2 block w-full" :value="old('customer_name')" required />
                                <x-input-error :messages="$errors->get('customer_name')" class="mt-2" />
                            </div>
                            <div>
                                <x-input-label for="customer_email" :value="__('Customer email')" />
                                <x-text-input id="customer_email" name="customer_email" type="email" class="mt-2 block w-full" :value="old('customer_email')" />
                                <x-input-error :messages="$errors->get('customer_email')" class="mt-2" />
                            </div>
                            <div>
                                <x-input-label for="date" :value="__('Invoice date')" />
                                <x-text-input id="date" name="date" type="date" class="mt-2 block w-full" :value="old('date', now()->toDateString())" required />
                                <x-input-error :messages="$errors->get('date')" class="mt-2" />
                            </div>
                            <div>
                                <x-input-label for="due_date" :value="__('Due date')" />
                                <x-text-input id="due_date" name="due_date" type="date" class="mt-2 block w-full" :value="old('due_date', now()->addDays($defaultPaymentTerms)->toDateString())" />
                                <x-input-error :messages="$errors->get('due_date')" class="mt-2" />
                            </div>
                            <div>
                                <x-input-label for="channel" :value="__('Sales channel')" />
                                <x-text-input id="channel" name="channel" type="text" class="mt-2 block w-full" :value="old('channel', 'direct')" />
                                <x-input-error :messages="$errors->get('channel')" class="mt-2" />
                            </div>
                            <div>
                                <x-input-label for="currency" :value="__('Currency')" />
                                <x-text-input id="currency" name="currency" type="text" maxlength="3" class="mt-2 block w-full uppercase" :value="old('currency', $defaultCurrency)" required />
                                <x-input-error :messages="$errors->get('currency')" class="mt-2" />
                            </div>
                            <div>
                                <x-input-label for="fx_rate" :value="__('FX rate to functional currency')" />
                                <x-text-input id="fx_rate" name="fx_rate" type="number" step="0.00000001" min="0.00000001" class="mt-2 block w-full" :value="old('fx_rate', 1)" required />
                                <x-input-error :messages="$errors->get('fx_rate')" class="mt-2" />
                            </div>
                            <div>
                                <x-input-label for="external_id" :value="__('External ID (idempotency)')" />
                                <x-text-input id="external_id" name="external_id" type="text" class="mt-2 block w-full" :value="old('external_id')" placeholder="{{ __('Optional marketplace ID') }}" />
                                <x-input-error :messages="$errors->get('external_id')" class="mt-2" />
                            </div>
                        </div>
                    </div>

                    <div class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-200">
                        <div class="flex items-center justify-between">
                            <h3 class="text-base font-semibold text-gray-900">{{ __('Lines') }}</h3>
                            <button type="button" @click="addLine()" class="rounded-md border border-gray-300 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50">{{ __('Add line') }}</button>
                        </div>

                        <div class="mt-4 overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead>
                                    <tr>
                                        <th class="py-2 pr-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Description') }}</th>
                                        <th class="w-28 py-2 px-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Account') }}</th>
                                        <th class="w-24 py-2 px-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Qty') }}</th>
                                        <th class="w-32 py-2 px-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Unit price') }}</th>
                                        <th class="w-24 py-2 px-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">{{ $taxLabel }} %</th>
                                        <th class="w-28 py-2 px-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Net') }}</th>
                                        <th class="w-10"></th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    <template x-for="(line, index) in lines" :key="index">
                                        <tr>
                                            <td class="py-2 pr-3">
                                                <input :name="`lines[${index}][description]`" x-model="line.description" type="text" class="block w-full rounded-md border-gray-300 text-sm shadow-sm" required>
                                            </td>
                                            <td class="py-2 px-3">
                                                <select :name="`lines[${index}][account_id]`" x-model="line.account_id" class="block w-full rounded-md border-gray-300 text-sm shadow-sm">
                                                    @foreach ($incomeAccounts as $account)
                                                        <option value="{{ $account->id }}">{{ $account->code }} - {{ $account->name }}</option>
                                                    @endforeach
                                                </select>
                                            </td>
                                            <td class="py-2 px-3">
                                                <input :name="`lines[${index}][quantity]`" x-model="line.quantity" type="number" step="0.001" min="0.001" class="block w-full rounded-md border-gray-300 text-sm shadow-sm">
                                            </td>
                                            <td class="py-2 px-3">
                                                <input :name="`lines[${index}][unit_price]`" x-model="line.unit_price" type="number" step="0.0001" min="0" class="block w-full rounded-md border-gray-300 text-sm shadow-sm">
                                            </td>
                                            <td class="py-2 px-3">
                                                <input :name="`lines[${index}][tax_rate]`" x-model="line.tax_rate" type="number" step="0.01" min="0" max="100" class="block w-full rounded-md border-gray-300 text-sm shadow-sm">
                                            </td>
                                            <td class="py-2 px-3 text-right text-sm font-medium text-gray-900" x-text="lineNet(line).toFixed(2)"></td>
                                            <td class="py-2 text-right">
                                                <button type="button" @click="removeLine(index)" x-show="lines.length > 1" class="text-sm text-red-600 hover:text-red-500">&times;</button>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>

                        <div class="mt-4 flex justify-end">
                            <dl class="w-full max-w-xs space-y-1 text-sm">
                                <div class="flex justify-between"><dt class="text-gray-500">{{ __('Net') }}</dt><dd class="font-medium" x-text="totals().net.toFixed(2)"></dd></div>
                                <div class="flex justify-between"><dt class="text-gray-500">{{ $taxLabel }}</dt><dd class="font-medium" x-text="totals().tax.toFixed(2)"></dd></div>
                                <div class="flex justify-between border-t border-gray-200 pt-1"><dt class="font-semibold">{{ __('Gross') }}</dt><dd class="font-semibold" x-text="totals().gross.toFixed(2)"></dd></div>
                            </dl>
                        </div>
                    </div>

                    <div class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-200">
                        <x-input-label for="notes" :value="__('Notes')" />
                        <textarea id="notes" name="notes" rows="2" class="mt-2 block w-full rounded-md border-gray-300 shadow-sm">{{ old('notes') }}</textarea>
                    </div>
                </div>

                <div class="mt-6 flex flex-wrap items-center justify-end gap-3">
                    <a href="{{ route('invoices.index') }}" class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-xs font-semibold uppercase tracking-widest text-gray-700 hover:bg-gray-50">{{ __('Cancel') }}</a>
                    <button type="submit" name="action" value="draft" class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-xs font-semibold uppercase tracking-widest text-gray-700 hover:bg-gray-50">{{ __('Save Draft') }}</button>
                    <button type="submit" name="action" value="post" class="inline-flex items-center rounded-md bg-indigo-600 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-indigo-500">{{ __('Save & Post') }}</button>
                </div>
            </form>
        </div>
    </div>

    @push('scripts')
        <script>
            function invoiceForm(initialLines, defaultTaxRate) {
                return {
                    lines: initialLines.length ? initialLines : [{ description: '', quantity: 1, unit_price: '', tax_rate: defaultTaxRate, account_id: null }],
                    addLine() {
                        this.lines.push({ description: '', quantity: 1, unit_price: '', tax_rate: defaultTaxRate, account_id: this.lines[0]?.account_id ?? null });
                    },
                    removeLine(index) {
                        if (this.lines.length > 1) this.lines.splice(index, 1);
                    },
                    lineNet(line) {
                        return Math.round((Number(line.quantity || 0) * Number(line.unit_price || 0)) * 100) / 100;
                    },
                    totals() {
                        let net = 0, tax = 0;
                        for (const line of this.lines) {
                            const lineNet = this.lineNet(line);
                            net += lineNet;
                            tax += Math.round(lineNet * Number(line.tax_rate || 0)) / 100;
                        }
                        return { net, tax, gross: net + tax };
                    },
                };
            }
        </script>
    @endpush
</x-app-layout>
