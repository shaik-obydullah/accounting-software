<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Cash Book') }}
            </h2>
            @if (auth()->user()->can(\App\Support\Permissions::CREATE_CASHBOOK_TRANSACTIONS))
                <a href="{{ route('cashbook.create') }}" class="inline-flex items-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">
                    {{ __('Record Transaction') }}
                </a>
            @endif
        </div>
    </x-slot>

    <div class="py-6">
        <div class="w-full px-3 sm:px-5 lg:px-6">
            @if (session('status'))
                <div class="mb-4 rounded-md bg-green-50 p-4 text-sm text-green-700">
                    {{ __(ucfirst(str_replace('-', ' ', session('status'))).'.') }}
                </div>
            @endif

            @if ($cashAccount)
                <div class="mb-4 grid gap-4 sm:grid-cols-2">
                    <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-200">
                        <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Cash Book Balance') }}</p>
                        <p class="mt-1 text-2xl font-semibold text-gray-900">{{ $cashbookBalance }}</p>
                        <p class="mt-1 text-xs text-gray-500">{{ $cashAccount->code }} - {{ $cashAccount->name }}</p>
                    </div>
                    <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-200">
                        <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('General Ledger Balance') }}</p>
                        <p class="mt-1 text-2xl font-semibold text-gray-900">{{ $ledgerBalance }}</p>
                        @if (bccomp($cashbookBalance, $ledgerBalance, 2) === 0)
                            <p class="mt-1 text-xs font-medium text-green-700">{{ __('Balances match.') }}</p>
                        @else
                            <p class="mt-1 text-xs font-medium text-red-700">{{ __('Out of balance - investigate postings.') }}</p>
                        @endif
                    </div>
                </div>
            @endif

            <div class="rounded-xl bg-white shadow-sm ring-1 ring-gray-200">
                <div class="border-b border-gray-200 px-6 py-4">
                    <form method="GET" action="{{ route('cashbook.index') }}" class="flex flex-col gap-3 sm:flex-row sm:items-end">
                        <div class="sm:w-80">
                            <x-input-label for="cash_account_id" :value="__('Cash Account')" />
                            <select id="cash_account_id" name="cash_account_id" class="mt-2 block h-9 w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                @foreach ($cashAccounts as $account)
                                    <option value="{{ $account->id }}" @selected($cashAccount && (int) $cashAccount->id === (int) $account->id)>
                                        {{ $account->code }} - {{ $account->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <button type="submit" class="inline-flex h-9 items-center self-end rounded-md bg-gray-800 px-3 text-xs font-semibold uppercase tracking-widest text-white hover:bg-gray-700 focus:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                            {{ __('Filter') }}
                        </button>
                    </form>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Date') }}</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Number') }}</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Type') }}</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Counter Account') }}</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Particulars') }}</th>
                                <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Receipt') }}</th>
                                <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Payment') }}</th>
                                <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Balance') }}</th>
                                @if ($canVoid)
                                    <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Actions') }}</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 bg-white">
                            @forelse ($rows as $transaction)
                                <tr class="hover:bg-gray-50/70">
                                    <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-600">{{ \App\Models\Setting::formatDate($transaction->date) }}</td>
                                    <td class="whitespace-nowrap px-6 py-4 text-sm font-medium text-gray-900">{{ $transaction->number }}</td>
                                    <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-600">
                                        {{ $transaction->direction === \App\Models\CashbookTransaction::DIRECTION_RECEIPT ? __('Receipt') : __('Payment') }}
                                        @if ($transaction->voided_at)
                                            <span class="ml-1 inline-flex rounded-full bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-700">{{ __('Voided') }}</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-600">
                                        {{ $transaction->counterAccount?->code }} - {{ $transaction->counterAccount?->name }}
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-600">{{ $transaction->description }}</td>
                                    <td class="whitespace-nowrap px-6 py-4 text-right text-sm text-gray-900">
                                        {{ $transaction->direction === \App\Models\CashbookTransaction::DIRECTION_RECEIPT ? $transaction->amount : '' }}
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-4 text-right text-sm text-gray-900">
                                        {{ $transaction->direction === \App\Models\CashbookTransaction::DIRECTION_PAYMENT ? $transaction->amount : '' }}
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-4 text-right text-sm font-medium text-gray-900">{{ $transaction->running_balance }}</td>
                                    @if ($canVoid)
                                        <td class="whitespace-nowrap px-6 py-4 text-right text-sm">
                                            @if ($transaction->voided_at === null)
                                                <form method="POST" action="{{ route('cashbook.destroy', $transaction) }}" onsubmit="return confirm('{{ __('Void this transaction? A reversing journal will be posted.') }}')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="inline-flex items-center rounded-md border border-red-200 px-3 py-1.5 text-xs font-semibold text-red-700 hover:bg-red-50">{{ __('Void') }}</button>
                                                </form>
                                            @endif
                                        </td>
                                    @endif
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ $canVoid ? 9 : 8 }}" class="px-6 py-12 text-center text-sm text-gray-500">
                                        {{ __('No cash transactions recorded yet.') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="border-t border-gray-200 px-6 py-4">
                    {{ $transactions->links() }}
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
