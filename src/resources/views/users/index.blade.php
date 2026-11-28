<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Users') }}
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="w-full px-3 sm:px-5 lg:px-6">
            <div class="rounded-xl bg-white shadow-sm ring-1 ring-gray-200">
                <div class="border-b border-gray-200 px-6 py-4">
                    <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                        <form method="GET" action="{{ route('users.index') }}" class="flex items-center gap-2 text-sm text-gray-600">
                            <label for="per_page" class="whitespace-nowrap">{{ __('Show') }}</label>
                            <select id="per_page" name="per_page" onchange="this.form.submit()" class="rounded-lg border-gray-300 py-1.5 pl-3 pr-8 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                                @foreach ([10, 25, 50] as $size)
                                    <option value="{{ $size }}" @selected($filters['per_page'] === $size)>{{ $size }}</option>
                                @endforeach
                            </select>
                            <span class="whitespace-nowrap">{{ __('entries') }}</span>
                            <input type="hidden" name="search" value="{{ $filters['search'] }}">
                            <input type="hidden" name="sort" value="{{ $filters['sort'] }}">
                            <input type="hidden" name="direction" value="{{ $filters['direction'] }}">
                        </form>

                        <form method="GET" action="{{ route('users.index') }}" class="flex w-full items-center gap-2 lg:w-auto">
                            <input type="hidden" name="per_page" value="{{ $filters['per_page'] }}">
                            <input type="hidden" name="sort" value="{{ $filters['sort'] }}">
                            <input type="hidden" name="direction" value="{{ $filters['direction'] }}">
                            <label for="search" class="whitespace-nowrap text-sm text-gray-600">{{ __('Search:') }}</label>
                            <div class="relative w-full lg:w-64">
                                <input
                                    id="search"
                                    name="search"
                                    type="text"
                                    value="{{ $filters['search'] }}"
                                    placeholder="{{ __('Search users...') }}"
                                    class="block w-full rounded-lg border-gray-300 py-1.5 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                >
                            </div>
                            @if ($filters['search'] !== '')
                                <a href="{{ route('users.index', ['per_page' => $filters['per_page'], 'sort' => $filters['sort'], 'direction' => $filters['direction']]) }}" class="text-sm font-medium text-gray-500 hover:text-gray-700">{{ __('Clear') }}</a>
                            @endif
                        </form>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            @php
                                $sortLink = function (string $column, string $label) use ($filters) {
                                    $nextDirection = ($filters['sort'] === $column && $filters['direction'] === 'asc') ? 'desc' : 'asc';
                                    $url = route('users.index', array_merge(request()->query(), [
                                        'sort' => $column,
                                        'direction' => $nextDirection,
                                        'page' => 1,
                                    ]));
                                    $isActive = $filters['sort'] === $column;
                                    $arrow = ! $isActive ? '↕' : ($filters['direction'] === 'asc' ? '↑' : '↓');

                                    return ['url' => $url, 'label' => $label, 'arrow' => $arrow, 'active' => $isActive];
                                };
                                $nameSort = $sortLink('name', __('User'));
                                $emailSort = $sortLink('email', __('Email'));
                            @endphp
                            <tr>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                    <div class="inline-flex items-center gap-3">
                                        <a href="{{ $nameSort['url'] }}" class="inline-flex items-center gap-1 hover:text-gray-700">
                                            {{ $nameSort['label'] }}
                                            <span class="{{ $nameSort['active'] ? 'text-indigo-600' : 'text-gray-300' }}">{{ $nameSort['arrow'] }}</span>
                                        </a>
                                        <a href="{{ $emailSort['url'] }}" class="inline-flex items-center gap-1 text-[11px] font-medium normal-case tracking-normal text-gray-400 hover:text-gray-600">
                                            {{ $emailSort['label'] }}
                                            <span class="{{ $emailSort['active'] ? 'text-indigo-600' : 'text-gray-300' }}">{{ $emailSort['arrow'] }}</span>
                                        </a>
                                    </div>
                                </th>
                                <th scope="col" class="w-[22%] px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Roles') }}</th>
                                <th scope="col" class="w-[28%] px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Direct Permissions') }}</th>
                                <th scope="col" class="w-44 px-6 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('Action') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 bg-white">
                            @forelse ($users as $user)
                                <tr class="group hover:bg-gray-50/70">
                                    <td class="px-6 py-4">
                                        <div class="flex items-center gap-3">
                                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-indigo-100 text-xs font-semibold text-indigo-700">
                                                {{ collect(preg_split('/\s+/', trim($user->name), -1, PREG_SPLIT_NO_EMPTY))->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('') ?: '?' }}
                                            </div>
                                            <div class="min-w-0">
                                                <div class="flex items-center gap-2">
                                                    <div class="truncate text-sm font-medium text-gray-900">{{ $user->name }}</div>
                                                    @if (auth()->id() === $user->id)
                                                        <span class="inline-flex items-center rounded-full bg-gray-100 px-2 py-0.5 text-[11px] font-medium text-gray-600">{{ __('You') }}</span>
                                                    @endif
                                                </div>
                                                <div class="truncate text-sm text-gray-500">{{ $user->email }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4">
                                        @if ($user->roles->isNotEmpty())
                                            <div class="flex flex-wrap gap-1.5">
                                                @foreach ($user->roles as $role)
                                                    <span class="inline-flex items-center rounded-md bg-blue-50 px-2 py-1 text-xs font-medium text-blue-700 ring-1 ring-inset ring-blue-700/10">{{ $role->name }}</span>
                                                @endforeach
                                            </div>
                                        @else
                                            <span class="text-sm text-gray-400">—</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4">
                                        @if ($user->permissions->isNotEmpty())
                                            <div class="flex flex-wrap gap-1.5">
                                                @foreach ($user->permissions->take(3) as $permission)
                                                    <span class="inline-flex items-center rounded-md bg-gray-50 px-2 py-1 text-xs font-medium text-gray-600 ring-1 ring-inset ring-gray-500/10">{{ $permission->name }}</span>
                                                @endforeach
                                                @if ($user->permissions->count() > 3)
                                                    <span class="inline-flex items-center rounded-md bg-gray-100 px-2 py-1 text-xs font-medium text-gray-600">+{{ $user->permissions->count() - 3 }}</span>
                                                @endif
                                            </div>
                                        @else
                                            <span class="text-sm text-gray-400">—</span>
                                        @endif
                                    </td>
                                    <td class="min-w-[11rem] whitespace-nowrap px-6 py-4 text-right">
                                        <a href="{{ route('users.edit', $user) }}" class="inline-flex items-center rounded-md bg-indigo-600 px-3 py-2 text-xs font-semibold text-white shadow-sm hover:bg-indigo-500">
                                            {{ __('Manage Access') }}
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-6 py-12 text-center text-sm text-gray-500">
                                        {{ __('No matching users found.') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="border-t border-gray-200 px-6 py-4">
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                        <p class="text-sm text-gray-600">
                            {{ __('Showing') }}
                            <span class="font-medium">{{ $users->firstItem() ?? 0 }}</span>
                            {{ __('to') }}
                            <span class="font-medium">{{ $users->lastItem() ?? 0 }}</span>
                            {{ __('of') }}
                            <span class="font-medium">{{ $users->total() }}</span>
                            {{ __('entries') }}
                        </p>
                        <div>
                            {{ $users->onEachSide(1)->links() }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
