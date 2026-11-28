<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Record Cash Transaction') }}</h2>
    </x-slot>

    <div class="py-6">
        <div class="w-full px-3 sm:px-5 lg:px-6">
            <div class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-200">
                <form method="POST" action="{{ route('cashbook.store') }}">
                    @csrf

                    <div class="grid gap-6 md:grid-cols-2">
                        <div>
                            <x-input-label for="date" :value="__('Date')" />
                            <x-text-input id="date" name="date" type="date" class="mt-2 block w-full" :value="old('date', now()->toDateString())" required />
                            <x-input-error :messages="$errors->get('date')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="number" :value="__('Reference Number')" />
                            <x-text-input id="number" name="number" type="text" class="mt-2 block w-full" :value="old('number')" placeholder="CR-0001" required />
                            <x-input-error :messages="$errors->get('number')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="direction" :value="__('Direction')" />
                            <select id="direction" name="direction" class="mt-2 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
                                <option value="">{{ __('Select direction') }}</option>
                                <option value="{{ \App\Models\CashbookTransaction::DIRECTION_RECEIPT }}" @selected(old('direction') === \App\Models\CashbookTransaction::DIRECTION_RECEIPT)>
                                    {{ __('Cash Received (Receipt)') }}
                                </option>
                                <option value="{{ \App\Models\CashbookTransaction::DIRECTION_PAYMENT }}" @selected(old('direction') === \App\Models\CashbookTransaction::DIRECTION_PAYMENT)>
                                    {{ __('Cash Paid (Payment)') }}
                                </option>
                            </select>
                            <x-input-error :messages="$errors->get('direction')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="cash_account_id" :value="__('Cash Account')" />
                            <select id="cash_account_id" name="cash_account_id" class="mt-2 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
                                <option value="">{{ __('Select cash account') }}</option>
                                @foreach ($cashAccounts as $account)
                                    <option value="{{ $account->id }}" @selected((string) old('cash_account_id') === (string) $account->id)>
                                        {{ $account->code }} - {{ $account->name }}
                                    </option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('cash_account_id')" class="mt-2" />
                        </div>

                        <div class="md:col-span-2">
                            <x-input-label for="counter_account_id" :value="__('Counter Account')" />
                            <select id="counter_account_id" name="counter_account_id" class="mt-2 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
                                <option value="">{{ __('Select account') }}</option>
                                <optgroup label="{{ __('Sources of cash (receipts)') }}">
                                    @foreach ($counterAccounts as $account)
                                        @if (in_array($account->type, $receiptTypes, true))
                                            <option value="{{ $account->id }}" @selected((string) old('counter_account_id') === (string) $account->id)>
                                                {{ $account->code }} - {{ $account->name }} ({{ $account->type }})
                                            </option>
                                        @endif
                                    @endforeach
                                </optgroup>
                                <optgroup label="{{ __('Destinations of cash (payments)') }}">
                                    @foreach ($counterAccounts as $account)
                                        @if (in_array($account->type, $paymentTypes, true))
                                            <option value="{{ $account->id }}" @selected((string) old('counter_account_id') === (string) $account->id)>
                                                {{ $account->code }} - {{ $account->name }} ({{ $account->type }})
                                            </option>
                                        @endif
                                    @endforeach
                                </optgroup>
                            </select>
                            <p class="mt-1 text-xs text-gray-500">{{ __('Receipts credit the source account; payments debit the destination account.') }}</p>
                            <x-input-error :messages="$errors->get('counter_account_id')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="amount" :value="__('Amount')" />
                            <x-text-input id="amount" name="amount" type="number" step="0.01" min="0.01" class="mt-2 block w-full" :value="old('amount')" required />
                            <x-input-error :messages="$errors->get('amount')" class="mt-2" />
                        </div>

                        <div class="md:col-span-2">
                            <x-input-label for="description" :value="__('Description')" />
                            <textarea id="description" name="description" rows="3" class="mt-2 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>{{ old('description') }}</textarea>
                            <x-input-error :messages="$errors->get('description')" class="mt-2" />
                        </div>
                    </div>

                    <div class="mt-6 flex items-center justify-end gap-3">
                        <a href="{{ route('cashbook.index') }}" class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-xs font-semibold uppercase tracking-widest text-gray-700 hover:bg-gray-50">{{ __('Cancel') }}</a>
                        <x-primary-button>{{ __('Record Transaction') }}</x-primary-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
