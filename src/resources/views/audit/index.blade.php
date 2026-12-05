<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Audit Log') }}</h2>
    </x-slot>

    <div class="py-6">
        <div class="w-full space-y-4 px-3 sm:px-5 lg:px-6">
            <p class="max-w-3xl text-sm text-gray-600">{{ __('Append-only record of postings, reversals, period changes and exports.') }}</p>

            <div class="rounded-xl bg-white shadow-sm ring-1 ring-gray-200">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('When') }}</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Actor') }}</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Action') }}</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Entity') }}</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Details') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($events as $event)
                                <tr class="align-top hover:bg-gray-50/70">
                                    <td class="whitespace-nowrap px-6 py-3 text-sm text-gray-600">{{ \App\Models\Setting::formatDateTime($event->created_at) }}</td>
                                    <td class="whitespace-nowrap px-6 py-3 text-sm text-gray-700">{{ $event->actor?->name ?? __('System') }}</td>
                                    <td class="whitespace-nowrap px-6 py-3 text-sm font-medium text-gray-900">{{ $event->action }}</td>
                                    <td class="px-6 py-3 text-sm text-gray-600">{{ class_basename($event->entity_type) }}{{ $event->entity_id ? ' #'.$event->entity_id : '' }}</td>
                                    <td class="px-6 py-3 text-xs text-gray-500">
                                        @if ($event->after)
                                            <code class="break-all">{{ \Illuminate\Support\Str::limit(json_encode($event->after), 220) }}</code>
                                        @else
                                            —
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-6 py-12 text-center text-sm text-gray-500">{{ __('No audit events yet.') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-gray-200 px-6 py-4">{{ $events->links() }}</div>
            </div>
        </div>
    </div>
</x-app-layout>
