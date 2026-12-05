<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Journal Entries') }}</h2>
            @can(\App\Support\Permissions::CREATE_JOURNALS)
                <a href="{{ route('journal-entries.create') }}" class="inline-flex items-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">{{ __('New Journal') }}</a>
            @endcan
        </div>
    </x-slot>

    <div class="py-6">
        <div class="w-full space-y-4 px-3 sm:px-5 lg:px-6">
            @if (session('status'))
                <div class="rounded-md bg-green-50 p-4 text-sm text-green-700">{{ __(ucfirst(str_replace('-', ' ', session('status'))).'.') }}</div>
            @endif

            <div class="rounded-xl bg-white shadow-sm ring-1 ring-gray-200">
                <div class="border-b border-gray-200 px-6 py-4">
                    <form method="GET" class="flex flex-col gap-3 sm:flex-row sm:items-end">
                        <div class="sm:w-44">
                            <x-input-label for="status" :value="__('Status')" />
                            <select id="status" name="status" class="mt-2 block w-full rounded-md border-gray-300 text-sm shadow-sm">
                                <option value="">{{ __('All') }}</option>
                                <option value="draft" @selected(request('status') === 'draft')>{{ __('Draft') }}</option>
                                <option value="posted" @selected(request('status') === 'posted')>{{ __('Posted') }}</option>
                            </select>
                        </div>
                        <div class="sm:w-44">
                            <x-input-label for="kind" :value="__('Kind')" />
                            <select id="kind" name="kind" class="mt-2 block w-full rounded-md border-gray-300 text-sm shadow-sm">
                                <option value="">{{ __('All') }}</option>
                                <option value="posting" @selected(request('kind') === 'posting')>{{ __('Posting') }}</option>
                                <option value="reversal" @selected(request('kind') === 'reversal')>{{ __('Reversal') }}</option>
                            </select>
                        </div>
                        <button class="inline-flex h-9 items-center rounded-md bg-gray-800 px-3 text-xs font-semibold uppercase tracking-widest text-white hover:bg-gray-700">{{ __('Filter') }}</button>
                    </form>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Date') }}</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Description') }}</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Reference') }}</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Status') }}</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Kind') }}</th>
                                <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Debit') }}</th>
                                <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Credit') }}</th>
                                <th class="px-6 py-3"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($journals as $journal)
                                <tr class="hover:bg-gray-50/70">
                                    <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-600">{{ \App\Models\Setting::formatDate($journal->date) }}</td>
                                    <td class="px-6 py-4 text-sm text-gray-900">{{ $journal->description }}</td>
                                    <td class="px-6 py-4 text-sm text-gray-600">{{ $journal->reference ?: '—' }}</td>
                                    <td class="whitespace-nowrap px-6 py-4 text-sm">
                                        <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium {{ $journal->status === 'posted' ? 'bg-blue-50 text-blue-700' : 'bg-gray-100 text-gray-700' }}">{{ ucfirst($journal->status) }}</span>
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-600">{{ ucfirst($journal->kind) }}</td>
                                    <td class="whitespace-nowrap px-6 py-4 text-right text-sm text-gray-900">{{ \App\Models\Setting::formatMoney($journal->totalDebit()) }}</td>
                                    <td class="whitespace-nowrap px-6 py-4 text-right text-sm text-gray-900">{{ \App\Models\Setting::formatMoney($journal->totalCredit()) }}</td>
                                    <td class="whitespace-nowrap px-6 py-4 text-right text-sm">
                                        <a href="{{ route('journal-entries.show', $journal) }}" class="text-indigo-600 hover:text-indigo-500">{{ __('View') }}</a>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="8" class="px-6 py-12 text-center text-sm text-gray-500">{{ __('No journals yet.') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-gray-200 px-6 py-4">{{ $journals->links() }}</div>
            </div>
        </div>
    </div>
</x-app-layout>
