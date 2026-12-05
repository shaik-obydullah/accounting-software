<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Journal') }} #{{ $journal->id }}</h2>
                <p class="mt-1 text-sm text-gray-500">{{ $journal->description }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('journal-entries.index') }}" class="inline-flex items-center rounded-md border border-gray-300 bg-white px-3 py-2 text-xs font-semibold uppercase tracking-widest text-gray-700 hover:bg-gray-50">{{ __('Back') }}</a>

                @if ($journal->status === \App\Models\JournalEntry::STATUS_DRAFT)
                    @can(\App\Support\Permissions::POST_JOURNALS)
                        <form method="POST" action="{{ route('journal-entries.post', $journal) }}">
                            @csrf
                            <button class="inline-flex items-center rounded-md bg-indigo-600 px-3 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-indigo-500">{{ __('Post') }}</button>
                        </form>
                    @endcan
                @elseif ($journal->kind === \App\Models\JournalEntry::KIND_POSTING)
                    @can(\App\Support\Permissions::REVERSE_JOURNALS)
                        @if (! $journal->reversedBy->count())
                            <form method="POST" action="{{ route('journal-entries.reverse', $journal) }}" onsubmit="return confirm('{{ __('Post a mirror reversal journal?') }}')">
                                @csrf
                                <button class="inline-flex items-center rounded-md border border-red-200 bg-white px-3 py-2 text-xs font-semibold uppercase tracking-widest text-red-700 hover:bg-red-50">{{ __('Reverse') }}</button>
                            </form>
                        @endif
                    @endcan
                @endif
            </div>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="w-full space-y-6 px-3 sm:px-5 lg:px-6">
            @if (session('status'))
                <div class="rounded-md bg-green-50 p-4 text-sm text-green-700">{{ __(ucfirst(str_replace('-', ' ', session('status'))).'.') }}</div>
            @endif

            <div class="grid gap-4 sm:grid-cols-4">
                <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-200">
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Date') }}</p>
                    <p class="mt-1 text-lg font-semibold">{{ \App\Models\Setting::formatDate($journal->date) }}</p>
                </div>
                <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-200">
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Status') }}</p>
                    <p class="mt-2">
                        <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium {{ $journal->status === 'posted' ? 'bg-blue-50 text-blue-700' : 'bg-gray-100 text-gray-700' }}">{{ ucfirst($journal->status) }}</span>
                        <span class="ml-1 inline-flex rounded-full bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-700">{{ ucfirst($journal->kind) }}</span>
                    </p>
                </div>
                <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-200">
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Reference') }}</p>
                    <p class="mt-1 text-lg font-semibold">{{ $journal->reference ?: '—' }}</p>
                </div>
                <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-200">
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Created by') }}</p>
                    <p class="mt-1 text-sm font-medium">{{ $journal->creator?->name ?? '—' }}</p>
                    <p class="text-xs text-gray-500">{{ $journal->posted_at ? \App\Models\Setting::formatDateTime($journal->posted_at) : __('Not posted') }}</p>
                </div>
            </div>

            @if ($journal->reverses)
                <div class="rounded-md bg-amber-50 p-4 text-sm text-amber-800">
                    {{ __('This journal reverses journal #:id.', ['id' => $journal->reverses->id]) }}
                    <a href="{{ route('journal-entries.show', $journal->reverses) }}" class="font-semibold underline">{{ __('Open original') }}</a>
                </div>
            @endif

            @if ($journal->reversedBy->count())
                <div class="rounded-md bg-amber-50 p-4 text-sm text-amber-800">
                    {{ __('This journal has been reversed by journal #:id.', ['id' => $journal->reversedBy->first()->id]) }}
                    <a href="{{ route('journal-entries.show', $journal->reversedBy->first()) }}" class="font-semibold underline">{{ __('Open reversal') }}</a>
                </div>
            @endif

            <div class="rounded-xl bg-white shadow-sm ring-1 ring-gray-200">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Account') }}</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Description') }}</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Cost centre') }}</th>
                                <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Debit') }}</th>
                                <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Credit') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($journal->lines as $line)
                                <tr>
                                    <td class="px-6 py-3 text-sm text-gray-700">{{ $line->account?->code }} - {{ $line->account?->name }}</td>
                                    <td class="px-6 py-3 text-sm text-gray-600">{{ $line->description }}</td>
                                    <td class="px-6 py-3 text-sm text-gray-600">{{ $line->cost_centre ?: '—' }}</td>
                                    <td class="px-6 py-3 text-right text-sm text-gray-900">{{ bccomp((string) $line->debit, '0', 2) === 1 ? \App\Models\Setting::formatMoney($line->debit) : '' }}</td>
                                    <td class="px-6 py-3 text-right text-sm text-gray-900">{{ bccomp((string) $line->credit, '0', 2) === 1 ? \App\Models\Setting::formatMoney($line->credit) : '' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="bg-gray-50">
                            <tr>
                                <td colspan="3" class="px-6 py-3 text-right text-sm font-semibold text-gray-700">{{ __('Totals') }}</td>
                                <td class="px-6 py-3 text-right text-sm font-semibold text-gray-900">{{ \App\Models\Setting::formatMoney($journal->totalDebit()) }}</td>
                                <td class="px-6 py-3 text-right text-sm font-semibold text-gray-900">{{ \App\Models\Setting::formatMoney($journal->totalCredit()) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
