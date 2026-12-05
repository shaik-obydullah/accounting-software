<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Accounting Periods') }}</h2>
    </x-slot>

    <div class="py-6">
        <div class="w-full space-y-4 px-3 sm:px-5 lg:px-6">
            @if (session('status'))
                <div class="rounded-md bg-green-50 p-4 text-sm text-green-700">{{ __(ucfirst(str_replace('-', ' ', session('status'))).'.') }}</div>
            @endif

            @if ($errors->any())
                <div class="rounded-md bg-red-50 p-4 text-sm text-red-700">
                    <ul class="list-disc space-y-1 pl-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                </div>
            @endif

            <p class="max-w-3xl text-sm text-gray-600">{{ __('A period can be closed only when it contains no draft journals and its trial balance balances. Reopening a closed period is audited.') }}</p>

            <div class="rounded-xl bg-white shadow-sm ring-1 ring-gray-200">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Period') }}</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Start') }}</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('End') }}</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Status') }}</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Closed') }}</th>
                                <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($periods as $period)
                                <tr class="hover:bg-gray-50/70">
                                    <td class="whitespace-nowrap px-6 py-4 text-sm font-medium text-gray-900">{{ $period->label() }}</td>
                                    <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-600">{{ \App\Models\Setting::formatDate($period->start) }}</td>
                                    <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-600">{{ \App\Models\Setting::formatDate($period->end) }}</td>
                                    <td class="whitespace-nowrap px-6 py-4 text-sm">
                                        @php
                                            $badge = match ($period->status) {
                                                'open' => 'bg-green-50 text-green-700',
                                                'closed' => 'bg-blue-50 text-blue-700',
                                                'locked' => 'bg-gray-100 text-gray-700',
                                                default => 'bg-amber-50 text-amber-700',
                                            };
                                        @endphp
                                        <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium {{ $badge }}">{{ ucfirst(str_replace('_', ' ', $period->status)) }}</span>
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-600">{{ $period->closed_at ? \App\Models\Setting::formatDateTime($period->closed_at) : '—' }}</td>
                                    <td class="whitespace-nowrap px-6 py-4 text-right text-sm">
                                        @if ($period->status === \App\Models\Period::STATUS_OPEN)
                                            <form method="POST" action="{{ route('periods.close', $period) }}" onsubmit="return confirm('{{ __('Close this period? No further postings will be allowed.') }}')">
                                                @csrf
                                                <button class="rounded-md border border-gray-300 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50">{{ __('Close') }}</button>
                                            </form>
                                        @elseif ($period->status === \App\Models\Period::STATUS_CLOSED)
                                            <form method="POST" action="{{ route('periods.reopen', $period) }}" onsubmit="return confirm('{{ __('Reopen this period? This is audited.') }}')">
                                                @csrf
                                                <button class="rounded-md border border-amber-300 bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-800 hover:bg-amber-100">{{ __('Reopen') }}</button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-gray-200 px-6 py-4">{{ $periods->links() }}</div>
            </div>
        </div>
    </div>
</x-app-layout>
