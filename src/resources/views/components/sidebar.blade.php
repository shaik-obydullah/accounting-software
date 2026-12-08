@php
    $user = auth()->user();
    $can = fn (string $permission): bool => $user->can($permission);
@endphp

<aside
    x-data="{
        collapsed: localStorage.getItem('accounting_sidebar_collapsed') === '1',
        toggle() {
            this.collapsed = ! this.collapsed;
            localStorage.setItem('accounting_sidebar_collapsed', this.collapsed ? '1' : '0');
        }
    }"
    :class="collapsed ? 'w-20' : 'w-64'"
    class="sticky top-0 flex h-screen shrink-0 flex-col border-r border-gray-200 bg-white transition-all duration-200"
    aria-label="Main navigation"
>
    <div class="flex h-14 items-center border-b border-gray-100" :class="collapsed ? 'justify-center px-2' : 'justify-between px-3'">
        <span x-show="! collapsed" class="text-xs font-semibold uppercase tracking-wider text-gray-500">
            Accounting
        </span>

        <button
            type="button"
            @click="toggle()"
            :aria-label="collapsed ? 'Expand sidebar' : 'Collapse sidebar'"
            :aria-expanded="! collapsed"
            class="inline-flex h-8 w-8 items-center justify-center rounded-md text-gray-500 hover:bg-gray-100 hover:text-gray-700 focus:outline-none focus:ring-2 focus:ring-indigo-500"
        >
            <svg
                :class="collapsed ? 'rotate-180' : ''"
                class="h-5 w-5 transition-transform duration-200"
                fill="none"
                viewBox="0 0 24 24"
                stroke="currentColor"
                aria-hidden="true"
            >
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 19l-7-7 7-7" />
            </svg>
        </button>
    </div>

    <nav class="flex-1 space-y-1 overflow-y-auto px-2.5 py-3" aria-label="Accounting modules">
        <x-sidebar-link :href="route('dashboard')" :active="request()->routeIs('dashboard')" label="Dashboard">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
            </svg>
        </x-sidebar-link>

        @if ($can(\App\Support\Permissions::VIEW_INVOICES))
            <x-sidebar-link :href="route('invoices.index')" :active="request()->routeIs('invoices.*')" label="Invoices">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 14h6m-6-4h6m2-6H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V6a2 2 0 00-2-2z" />
                </svg>
            </x-sidebar-link>
        @endif

        @if ($can(\App\Support\Permissions::VIEW_EXPENSES))
            <x-sidebar-link :href="route('expenses.index')" :active="request()->routeIs('expenses.*')" label="Expenses">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 6h18M3 12h18M3 18h18M7 3v18m10-18v18" />
                </svg>
            </x-sidebar-link>
        @endif

        @if ($can(\App\Support\Permissions::VIEW_CASHBOOK))
            <x-sidebar-link :href="route('cashbook.index')" :active="request()->routeIs('cashbook.*')" label="Cash Book">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 7h18v12H3V7zm0 4h18M7 7v4m10-4v4M7 15h4" />
                </svg>
            </x-sidebar-link>
        @endif

        @if ($can(\App\Support\Permissions::VIEW_JOURNALS))
            <x-sidebar-link :href="route('journal-entries.index')" :active="request()->routeIs('journal-entries.*')" label="Journal Entries">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </x-sidebar-link>
        @endif

        @if ($can(\App\Support\Permissions::VIEW_BANK))
            <x-sidebar-link :href="route('bank.index')" :active="request()->routeIs('bank.*')" label="Bank">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 10l9-6 9 6M4 10v9m4-9v9m4-9v9m4-9v9m4-9v9M3 19h18" />
                </svg>
            </x-sidebar-link>
        @endif

        @if ($can(\App\Support\Permissions::VIEW_REPORTS))
            <x-sidebar-link :href="route('reports.index')" :active="request()->routeIs('reports.*')" label="Reports">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 17V9m4 8V5m4 12v-7M4 19h16" />
                </svg>
            </x-sidebar-link>

            <x-sidebar-link :href="route('ai.assistant')" :active="request()->routeIs('ai.*')" label="AI Assistant">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9.813 15.904 9 18.75l-.813-2.846a4.5 4.5 0 0 0-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 0 0 3.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 0 0 3.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 0 0-3.09 3.09ZM18.259 8.715 18 9.75l-.259-1.035a3.375 3.375 0 0 0-2.455-2.456L14.25 6l1.036-.259a3.375 3.375 0 0 0 2.455-2.456L18 2.25l.259 1.035a3.375 3.375 0 0 0 2.456 2.456L21.75 6l-1.035.259a3.375 3.375 0 0 0-2.456 2.456Z" />
                </svg>
            </x-sidebar-link>
        @endif

        @if ($can(\App\Support\Permissions::MANAGE_PERIODS))
            <x-sidebar-link :href="route('periods.index')" :active="request()->routeIs('periods.*')" label="Periods">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 7V3m8 4V3M4 11h16M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                </svg>
            </x-sidebar-link>
        @endif

        @if ($can(\App\Support\Permissions::MANAGE_CHART_OF_ACCOUNTS))
            <x-sidebar-link :href="route('chart-of-accounts.index')" :active="request()->routeIs('chart-of-accounts.*')" label="Chart of Accounts">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 6h16M4 12h16M4 18h10" />
                </svg>
            </x-sidebar-link>
        @endif

        @if ($can(\App\Support\Permissions::VIEW_AUDIT))
            <x-sidebar-link :href="route('audit.index')" :active="request()->routeIs('audit.*')" label="Audit">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 5h6M9 9h6M9 13h4m-7 8h12a1 1 0 001-1V4a1 1 0 00-1-1H6a1 1 0 00-1 1v16a1 1 0 001 1z" />
                </svg>
            </x-sidebar-link>
        @endif

        @if ($can(\App\Support\Permissions::MANAGE_USERS))
            <x-sidebar-link :href="route('users.index')" :active="request()->routeIs('users.*')" label="Users">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                </svg>
            </x-sidebar-link>
        @endif
    </nav>

    <div class="border-t border-gray-100 px-2.5 py-2">
        @if ($can(\App\Support\Permissions::MANAGE_SETTINGS))
            <x-sidebar-link :href="route('settings.edit')" :active="request()->routeIs('settings.*')" label="Settings">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
            </x-sidebar-link>
        @endif

        <x-sidebar-link :href="route('profile.edit')" :active="request()->routeIs('profile.edit')" label="Profile">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
            </svg>
        </x-sidebar-link>

        <form method="POST" action="{{ route('logout') }}" class="mt-1">
            @csrf

            <button
                type="submit"
                class="flex w-full items-center gap-3 rounded-lg py-1.5 text-sm font-medium text-gray-600 transition-colors hover:bg-gray-100 hover:text-gray-900"
                :class="collapsed ? 'justify-center px-2' : 'justify-start px-3'"
                :title="collapsed ? 'Log Out' : null"
            >
                <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                </svg>
                <span x-show="! collapsed" class="truncate">{{ __('Log Out') }}</span>
            </button>
        </form>

        <div x-show="! collapsed" class="mt-2 px-3">
            <p class="truncate text-xs font-medium text-gray-800">{{ $user->name }}</p>
            <p class="truncate text-xs text-gray-500">{{ $user->email }}</p>
        </div>
    </div>
</aside>
