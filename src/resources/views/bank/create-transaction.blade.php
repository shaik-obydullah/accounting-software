<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Record Bank Transaction') }} — {{ $bankAccount->name }}</h2>
    </x-slot>

    <div class="py-6">
        <div class="w-full px-3 sm:px-5 lg:px-6">
            @if ($errors->any())
                <div class="mb-4 rounded-md bg-red-50 p-4 text-sm text-red-700">
                    <ul class="list-disc space-y-1 pl-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                </div>
            @endif

            <div class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-200">
                <form method="POST" action="{{ route('bank.transactions.store') }}">
                    @csrf
                    <input type="hidden" name="bank_account_id" value="{{ $bankAccount->id }}">

                    <div class="grid gap-6 md:grid-cols-2">
                        <div>
                            <x-input-label for="date" :value="__('Date')" />
                            <x-text-input id="date" name="date" type="date" class="mt-2 block w-full" :value="old('date', now()->toDateString())" required />
                            <x-input-error :messages="$errors->get('date')" class="mt-2" />
                        </div>
                        <div>
                            <x-input-label for="direction" :value="__('Direction')" />
                            <select id="direction" name="direction" class="mt-2 block w-full rounded-md border-gray-300 shadow-sm">
                                <option value="receipt" @selected(old('direction') === 'receipt')>{{ __('Money in (receipt)') }}</option>
                                <option value="payment" @selected(old('direction') === 'payment')>{{ __('Money out (payment)') }}</option>
                            </select>
                            <x-input-error :messages="$errors->get('direction')" class="mt-2" />
                        </div>
                        <div>
                            <x-input-label for="amount" :value="__('Amount')" />
                            <x-text-input id="amount" name="amount" type="number" step="0.01" min="0.01" class="mt-2 block w-full" :value="old('amount')" required />
                            <x-input-error :messages="$errors->get('amount')" class="mt-2" />
                        </div>
                        <div>
                            <x-input-label for="contra_account_id" :value="__('Counter account')" />
                            <select id="contra_account_id" name="contra_account_id" class="mt-2 block w-full rounded-md border-gray-300 shadow-sm">
                                @foreach ($contraAccounts as $account)
                                    <option value="{{ $account->id }}" @selected((string) old('contra_account_id') === (string) $account->id)>{{ $account->code }} - {{ $account->name }} ({{ $account->type }})</option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('contra_account_id')" class="mt-2" />
                        </div>
                        <div>
                            <x-input-label for="reference" :value="__('Reference')" />
                            <x-text-input id="reference" name="reference" type="text" class="mt-2 block w-full" :value="old('reference')" />
                            <x-input-error :messages="$errors->get('reference')" class="mt-2" />
                        </div>
                        <div class="md:col-span-2">
                            <x-input-label for="description" :value="__('Description')" />
                            <textarea id="description" name="description" rows="2" class="mt-2 block w-full rounded-md border-gray-300 shadow-sm" required>{{ old('description') }}</textarea>
                            <x-input-error :messages="$errors->get('description')" class="mt-2" />
                        </div>
                    </div>

                    <div class="mt-6 flex items-center justify-end gap-3">
                        <a href="{{ route('bank.show', $bankAccount) }}" class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-xs font-semibold uppercase tracking-widest text-gray-700 hover:bg-gray-50">{{ __('Cancel') }}</a>
                        <x-primary-button>{{ __('Record Transaction') }}</x-primary-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
