@php
    $links = [
        'reports.index' => __('Overview'),
        'reports.trial-balance' => __('Trial Balance'),
        'reports.income-statement' => __('Income Statement'),
        'reports.balance-sheet' => __('Balance Sheet'),
        'reports.cash-flow' => __('Cash Flow'),
        'reports.general-ledger' => __('General Ledger'),
        'reports.vat' => \App\Models\Setting::taxLabel().' '.__('Return'),
    ];
@endphp

<nav class="flex flex-wrap gap-2" aria-label="{{ __('Reports') }}">
    @foreach ($links as $route => $label)
        <a href="{{ route($route) }}"
            @class([
                'rounded-full px-3 py-1.5 text-sm font-medium transition-colors',
                'bg-indigo-600 text-white' => request()->routeIs($route),
                'bg-white text-gray-700 ring-1 ring-gray-200 hover:bg-gray-50' => ! request()->routeIs($route),
            ])>{{ $label }}</a>
    @endforeach
</nav>
