<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('New Journal Entry') }}</h2>
    </x-slot>

    <div class="py-6">
        <div class="w-full px-3 sm:px-5 lg:px-6">
            @if ($errors->any())
                <div class="mb-4 rounded-md bg-red-50 p-4 text-sm text-red-700">
                    <ul class="list-disc space-y-1 pl-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                </div>
            @endif

            @php
                $defaultLines = old('lines', [
                    ['account_id' => $accounts->first()?->id, 'debit' => '', 'credit' => '', 'description' => '', 'cost_centre' => ''],
                    ['account_id' => $accounts->skip(1)->first()?->id, 'debit' => '', 'credit' => '', 'description' => '', 'cost_centre' => ''],
                ]);
            @endphp

            <form method="POST" action="{{ route('journal-entries.store') }}" x-data="journalForm({{ \Illuminate\Support\Js::from($defaultLines) }})">
                @csrf

                <div class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-200">
                    <div class="grid gap-6 md:grid-cols-3">
                        <div>
                            <x-input-label for="date" :value="__('Date')" />
                            <x-text-input id="date" name="date" type="date" class="mt-2 block w-full" :value="old('date', now()->toDateString())" required />
                            <x-input-error :messages="$errors->get('date')" class="mt-2" />
                        </div>
                        <div class="md:col-span-2">
                            <x-input-label for="description" :value="__('Description')" />
                            <x-text-input id="description" name="description" type="text" class="mt-2 block w-full" :value="old('description')" required />
                            <x-input-error :messages="$errors->get('description')" class="mt-2" />
                        </div>
                        <div>
                            <x-input-label for="reference" :value="__('Reference')" />
                            <x-text-input id="reference" name="reference" type="text" class="mt-2 block w-full" :value="old('reference')" />
                            <x-input-error :messages="$errors->get('reference')" class="mt-2" />
                        </div>
                    </div>

                    <div class="mt-6 overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead>
                                <tr>
                                    <th class="py-2 pr-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Account') }}</th>
                                    <th class="w-40 py-2 px-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Description') }}</th>
                                    <th class="w-36 py-2 px-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Cost centre') }}</th>
                                    <th class="w-32 py-2 px-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Debit') }}</th>
                                    <th class="w-32 py-2 px-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Credit') }}</th>
                                    <th class="w-10"></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                <template x-for="(line, index) in lines" :key="index">
                                    <tr>
                                        <td class="py-2 pr-3">
                                            <select :name="`lines[${index}][account_id]`" x-model="line.account_id" class="block w-full rounded-md border-gray-300 text-sm shadow-sm">
                                                @foreach ($accounts as $account)
                                                    <option value="{{ $account->id }}">{{ $account->code }} - {{ $account->name }}</option>
                                                @endforeach
                                            </select>
                                        </td>
                                        <td class="py-2 px-3">
                                            <input :name="`lines[${index}][description]`" x-model="line.description" type="text" class="block w-full rounded-md border-gray-300 text-sm shadow-sm">
                                        </td>
                                        <td class="py-2 px-3">
                                            <input :name="`lines[${index}][cost_centre]`" x-model="line.cost_centre" type="text" class="block w-full rounded-md border-gray-300 text-sm shadow-sm">
                                        </td>
                                        <td class="py-2 px-3">
                                            <input :name="`lines[${index}][debit]`" x-model="line.debit" type="number" step="0.01" min="0" class="block w-full rounded-md border-gray-300 text-right text-sm shadow-sm" @input="clearOther(index, 'debit')">
                                        </td>
                                        <td class="py-2 px-3">
                                            <input :name="`lines[${index}][credit]`" x-model="line.credit" type="number" step="0.01" min="0" class="block w-full rounded-md border-gray-300 text-right text-sm shadow-sm" @input="clearOther(index, 'credit')">
                                        </td>
                                        <td class="py-2 text-right">
                                            <button type="button" @click="removeLine(index)" x-show="lines.length > 2" class="text-sm text-red-600 hover:text-red-500">&times;</button>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <button type="button" @click="addLine()" class="rounded-md border border-gray-300 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50">{{ __('Add line') }}</button>
                        <div class="flex gap-6 text-sm">
                            <span class="text-gray-500">{{ __('Debits') }}: <strong x-text="totals().debit.toFixed(2)"></strong></span>
                            <span class="text-gray-500">{{ __('Credits') }}: <strong x-text="totals().credit.toFixed(2)"></strong></span>
                            <span :class="totals().balanced ? 'text-green-700' : 'text-red-700'" x-text="totals().balanced ? '{{ __('Balanced') }}' : '{{ __('Out of balance') }}'"></span>
                        </div>
                    </div>
                </div>

                <div class="mt-6 flex flex-wrap items-center justify-end gap-3">
                    <a href="{{ route('journal-entries.index') }}" class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-xs font-semibold uppercase tracking-widest text-gray-700 hover:bg-gray-50">{{ __('Cancel') }}</a>
                    <button type="submit" name="action" value="draft" class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-xs font-semibold uppercase tracking-widest text-gray-700 hover:bg-gray-50">{{ __('Save Draft') }}</button>
                    <button type="submit" name="action" value="post" class="inline-flex items-center rounded-md bg-indigo-600 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-indigo-500">{{ __('Save & Post') }}</button>
                </div>
            </form>
        </div>
    </div>

    @push('scripts')
        <script>
            function journalForm(initialLines) {
                return {
                    lines: initialLines.length ? initialLines : [
                        { account_id: null, debit: '', credit: '', description: '', cost_centre: '' },
                        { account_id: null, debit: '', credit: '', description: '', cost_centre: '' },
                    ],
                    addLine() {
                        this.lines.push({ account_id: this.lines[0]?.account_id ?? null, debit: '', credit: '', description: '', cost_centre: '' });
                    },
                    removeLine(index) {
                        if (this.lines.length > 2) this.lines.splice(index, 1);
                    },
                    clearOther(index, field) {
                        if (Number(this.lines[index][field] || 0) > 0) {
                            this.lines[index][field === 'debit' ? 'credit' : 'debit'] = '';
                        }
                    },
                    totals() {
                        let debit = 0, credit = 0;
                        for (const line of this.lines) {
                            debit += Number(line.debit || 0);
                            credit += Number(line.credit || 0);
                        }
                        return { debit, credit, balanced: Math.abs(debit - credit) < 0.005 && debit > 0 };
                    },
                };
            }
        </script>
    @endpush
</x-app-layout>
