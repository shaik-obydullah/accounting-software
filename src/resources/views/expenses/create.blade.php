<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Record Expense') }}</h2>
    </x-slot>

    <div class="py-6">
        <div class="w-full px-3 sm:px-5 lg:px-6">
            @if ($errors->any())
                <div class="mb-4 rounded-md bg-red-50 p-4 text-sm text-red-700">
                    <ul class="list-disc space-y-1 pl-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                </div>
            @endif

            <div class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-200" x-data="{ net: '{{ old('net', '') }}', tax: '{{ old('tax', '0') }}', get gross() { return (Number(this.net || 0) + Number(this.tax || 0)).toFixed(2); } }">
                <form method="POST" action="{{ route('expenses.store') }}">
                    @csrf

                    <div class="grid gap-6 md:grid-cols-2">
                        <div>
                            <x-input-label for="reference" :value="__('Reference')" />
                            <x-text-input id="reference" name="reference" type="text" class="mt-2 block w-full" :value="old('reference', $nextReference)" required />
                            <x-input-error :messages="$errors->get('reference')" class="mt-2" />
                        </div>
                        <div>
                            <x-input-label for="date" :value="__('Date')" />
                            <x-text-input id="date" name="date" type="date" class="mt-2 block w-full" :value="old('date', now()->toDateString())" required />
                            <x-input-error :messages="$errors->get('date')" class="mt-2" />
                        </div>
                        <div>
                            <x-input-label for="vendor" :value="__('Vendor')" />
                            <x-text-input id="vendor" name="vendor" type="text" class="mt-2 block w-full" :value="old('vendor')" required />
                            <x-input-error :messages="$errors->get('vendor')" class="mt-2" />
                        </div>
                        <div>
                            <x-input-label for="category_account_id" :value="__('Expense category')" />
                            <select id="category_account_id" name="category_account_id" class="mt-2 block w-full rounded-md border-gray-300 shadow-sm">
                                @foreach ($expenseAccounts as $account)
                                    <option value="{{ $account->id }}" @selected((string) old('category_account_id') === (string) $account->id)>{{ $account->code }} - {{ $account->name }}</option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('category_account_id')" class="mt-2" />
                        </div>
                        <div>
                            <x-input-label for="payment_account_id" :value="__('Paid from')" />
                            <select id="payment_account_id" name="payment_account_id" class="mt-2 block w-full rounded-md border-gray-300 shadow-sm">
                                @foreach ($paymentAccounts as $account)
                                    <option value="{{ $account->id }}" @selected((string) old('payment_account_id') === (string) $account->id)>{{ $account->code }} - {{ $account->name }}</option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('payment_account_id')" class="mt-2" />
                        </div>
                        <div>
                            <x-input-label for="net" :value="__('Net')" />
                            <x-text-input id="net" name="net" type="number" step="0.01" min="0" class="mt-2 block w-full" x-model="net" required />
                            <x-input-error :messages="$errors->get('net')" class="mt-2" />
                        </div>
                        <div>
                            <x-input-label for="tax" :value="$taxLabel" />
                            <x-text-input id="tax" name="tax" type="number" step="0.01" min="0" class="mt-2 block w-full" x-model="tax" />
                            <p class="mt-1 text-xs text-gray-500">{{ __('Default rate: :rate%', ['rate' => rtrim(rtrim($defaultTaxRate, '0'), '.')]) }}</p>
                            <x-input-error :messages="$errors->get('tax')" class="mt-2" />
                        </div>
                        <div>
                            <x-input-label for="gross" :value="__('Gross')" />
                            <x-text-input id="gross" name="gross" type="number" step="0.01" class="mt-2 block w-full" x-bind:value="gross" required />
                            <x-input-error :messages="$errors->get('gross')" class="mt-2" />
                        </div>
                        <div class="md:col-span-2">
                            <label class="inline-flex items-center gap-2 text-sm text-gray-700">
                                <input type="hidden" name="tax_recoverable" value="0">
                                <input type="checkbox" name="tax_recoverable" value="1" class="rounded border-gray-300 text-indigo-600 shadow-sm" @checked(old('tax_recoverable', \App\Models\Setting::taxRegistered()))>
                                {{ __(':tax is recoverable (post to Input :tax)', ['tax' => $taxLabel]) }}
                            </label>
                        </div>
                        <div class="md:col-span-2">
                            <x-input-label for="description" :value="__('Description')" />
                            <textarea id="description" name="description" rows="2" class="mt-2 block w-full rounded-md border-gray-300 shadow-sm">{{ old('description') }}</textarea>
                        </div>
                    </div>

                    <div class="mt-6 flex items-center justify-end gap-3">
                        <a href="{{ route('expenses.index') }}" class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-xs font-semibold uppercase tracking-widest text-gray-700 hover:bg-gray-50">{{ __('Cancel') }}</a>
                        <x-primary-button>{{ __('Record Expense') }}</x-primary-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
