<x-app-layout>
    @php
        $user = auth()->user();
        $can = fn (string $permission): bool => $user->can($permission);
    @endphp

    <x-slot name="header">
        <div>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Dashboard') }}
            </h2>
            <p class="mt-1 text-sm text-gray-500">
                {{ __('Welcome back, :name.', ['name' => $user->name]) }}
            </p>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="w-full px-3 sm:px-5 lg:px-6 space-y-6">
            <section aria-labelledby="overview-heading">
                <div class="flex items-center justify-between">
                    <h3 id="overview-heading" class="text-base font-semibold text-gray-900">
                        {{ __('Financial overview') }}
                    </h3>
                    <span class="text-xs text-gray-500">{{ __('Sample figures') }}</span>
                </div>

                <div class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <div class="rounded-lg bg-white p-5 shadow-sm ring-1 ring-gray-200">
                        <p class="text-sm font-medium text-gray-500">{{ __('Revenue this month') }}</p>
                        <p class="mt-2 text-2xl font-semibold text-gray-900">$0.00</p>
                        <p class="mt-1 text-xs text-gray-400">{{ __('Connect your ledger for live data.') }}</p>
                    </div>

                    <div class="rounded-lg bg-white p-5 shadow-sm ring-1 ring-gray-200">
                        <p class="text-sm font-medium text-gray-500">{{ __('Outstanding invoices') }}</p>
                        <p class="mt-2 text-2xl font-semibold text-gray-900">0</p>
                        <p class="mt-1 text-xs text-gray-400">{{ __('Awaiting payment.') }}</p>
                    </div>

                    <div class="rounded-lg bg-white p-5 shadow-sm ring-1 ring-gray-200">
                        <p class="text-sm font-medium text-gray-500">{{ __('Expenses this month') }}</p>
                        <p class="mt-2 text-2xl font-semibold text-gray-900">$0.00</p>
                        <p class="mt-1 text-xs text-gray-400">{{ __('Recorded transactions.') }}</p>
                    </div>

                    <div class="rounded-lg bg-white p-5 shadow-sm ring-1 ring-gray-200">
                        <p class="text-sm font-medium text-gray-500">{{ __('Cash balance') }}</p>
                        <p class="mt-2 text-2xl font-semibold text-gray-900">$0.00</p>
                        <p class="mt-1 text-xs text-gray-400">{{ __('Across all accounts.') }}</p>
                    </div>
                </div>
            </section>

            <section aria-labelledby="quick-actions-heading">
                <h3 id="quick-actions-heading" class="text-base font-semibold text-gray-900">
                    {{ __('Quick actions') }}
                </h3>

                <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @if ($can(\App\Support\Permissions::CREATE_INVOICES))
                        <a href="{{ route('invoices.index') }}" class="block rounded-lg bg-white p-5 shadow-sm ring-1 ring-gray-200 transition hover:ring-indigo-300">
                            <span class="text-sm font-semibold text-indigo-700">{{ __('Create invoice') }} &rarr;</span>
                            <p class="mt-1 text-sm text-gray-600">{{ __('Add a new customer invoice.') }}</p>
                        </a>
                    @endif

                    @if ($can(\App\Support\Permissions::APPROVE_JOURNAL_ENTRIES))
                        <a href="{{ route('journal-entries.index') }}" class="block rounded-lg bg-white p-5 shadow-sm ring-1 ring-gray-200 transition hover:ring-indigo-300">
                            <span class="text-sm font-semibold text-indigo-700">{{ __('Review journal entries') }} &rarr;</span>
                            <p class="mt-1 text-sm text-gray-600">{{ __('Approve pending entries.') }}</p>
                        </a>
                    @endif

                    @if ($can(\App\Support\Permissions::VIEW_REPORTS))
                        <a href="{{ route('reports.index') }}" class="block rounded-lg bg-white p-5 shadow-sm ring-1 ring-gray-200 transition hover:ring-indigo-300">
                            <span class="text-sm font-semibold text-indigo-700">{{ __('View reports') }} &rarr;</span>
                            <p class="mt-1 text-sm text-gray-600">{{ __('Profit, loss, and balances.') }}</p>
                        </a>
                    @endif

                    @if ($can(\App\Support\Permissions::MANAGE_CHART_OF_ACCOUNTS))
                        <a href="{{ route('chart-of-accounts.index') }}" class="block rounded-lg bg-white p-5 shadow-sm ring-1 ring-gray-200 transition hover:ring-indigo-300">
                            <span class="text-sm font-semibold text-indigo-700">{{ __('Manage chart of accounts') }} &rarr;</span>
                            <p class="mt-1 text-sm text-gray-600">{{ __('Maintain your account structure.') }}</p>
                        </a>
                    @endif

                    @if ($can(\App\Support\Permissions::MANAGE_USERS))
                        <a href="{{ route('users.index') }}" class="block rounded-lg bg-white p-5 shadow-sm ring-1 ring-gray-200 transition hover:ring-indigo-300">
                            <span class="text-sm font-semibold text-indigo-700">{{ __('Manage users') }} &rarr;</span>
                            <p class="mt-1 text-sm text-gray-600">{{ __('Invite and manage access.') }}</p>
                        </a>
                    @endif
                </div>
            </section>
        </div>
    </div>
</x-app-layout>
