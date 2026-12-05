<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Bank Book') }}</h2>
    </x-slot>

    <div class="py-6">
        <div class="w-full space-y-4 px-3 sm:px-5 lg:px-6">
            <p class="max-w-3xl text-sm text-gray-600">
                {{ __('Bank accounts, cash accounts, credit cards and marketplace clearing balances. Statement lines are imported from CSV and reconciled against recorded transactions.') }}
            </p>

            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                @forelse ($accounts as $account)
                    @php($summary = $summaries[$account->id])
                    <a href="{{ route('bank.show', $account) }}" class="block rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-200 transition hover:ring-indigo-300">
                        <div class="flex items-start justify-between">
                            <div>
                                <p class="text-sm font-semibold text-gray-900">{{ $account->name }}</p>
                                <p class="text-xs text-gray-500">{{ $account->account?->code }} - {{ $account->account?->name }} &middot; {{ ucfirst(str_replace('_', ' ', $account->type)) }}</p>
                            </div>
                            <span class="inline-flex rounded-full bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-700">{{ ucfirst($account->type) }}</span>
                        </div>
                        <p class="mt-4 text-2xl font-semibold text-gray-900">{{ \App\Models\Setting::formatMoney($summary['book_balance']) }}</p>
                        <p class="mt-1 text-xs text-gray-500">{{ __('Book / General Ledger balance') }}</p>
                        <dl class="mt-3 grid grid-cols-2 gap-2 text-xs">
                            <div><dt class="text-gray-500">{{ __('Unreconciled transactions') }}</dt><dd class="font-semibold text-gray-800">{{ $summary['unreconciled_transactions'] }}</dd></div>
                            <div><dt class="text-gray-500">{{ __('Unmatched statement lines') }}</dt><dd class="font-semibold text-gray-800">{{ $summary['unmatched_lines'] }}</dd></div>
                        </dl>
                    </a>
                @empty
                    <div class="rounded-xl bg-white p-6 text-sm text-gray-500 shadow-sm ring-1 ring-gray-200">
                        {{ __('No bank accounts yet. Seed the chart of accounts and bank accounts first.') }}
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</x-app-layout>
