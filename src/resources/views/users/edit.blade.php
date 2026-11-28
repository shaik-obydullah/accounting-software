<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    {{ __('Manage User Access') }}
                </h2>
                <p class="mt-1 text-sm text-gray-500">{{ __('Update roles and direct permissions for this user.') }}</p>
            </div>
            <a href="{{ route('users.index') }}" class="inline-flex items-center gap-2 text-sm font-medium text-indigo-600 hover:text-indigo-900">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
                {{ __('Back to Users') }}
            </a>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="w-full px-3 sm:px-5 lg:px-6 space-y-6">
            @php
                $initials = collect(preg_split('/\s+/', trim($user->name), -1, PREG_SPLIT_NO_EMPTY))
                    ->take(2)
                    ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                    ->implode('');
                $isSelf = auth()->id() === $user->id;
                $canEdit = ! $isSelf || auth()->user()->hasRole(\App\Support\Roles::ADMIN);
            @endphp

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex items-center gap-4">
                            <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-indigo-100 text-lg font-semibold text-indigo-700">
                                {{ $initials !== '' ? $initials : '?' }}
                            </div>
                            <div>
                                <div class="flex items-center gap-2">
                                    <h3 class="text-lg font-semibold text-gray-900">{{ $user->name }}</h3>
                                    @if ($isSelf)
                                        <span class="inline-flex items-center rounded-full bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-600">{{ __('You') }}</span>
                                    @endif
                                </div>
                                <p class="text-sm text-gray-600">{{ $user->email }}</p>
                            </div>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            @forelse ($user->roles as $role)
                                <span class="inline-flex items-center rounded-full bg-indigo-50 px-2.5 py-1 text-xs font-medium text-indigo-700 ring-1 ring-inset ring-indigo-600/10">{{ $role->name }}</span>
                            @empty
                                <span class="text-sm text-gray-400">{{ __('No roles assigned') }}</span>
                            @endforelse
                        </div>
                    </div>

                    @if ($isSelf && ! $canEdit)
                        <div class="mt-5 rounded-md border border-amber-200 bg-amber-50 p-4">
                            <div class="flex gap-3">
                                <svg class="h-5 w-5 shrink-0 text-amber-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                                </svg>
                                <p class="text-sm text-amber-800">{{ __('Only super admins can change their own roles and permissions.') }}</p>
                            </div>
                        </div>
                    @elseif ($isSelf)
                        <div class="mt-5 rounded-md border border-amber-200 bg-amber-50 p-4">
                            <div class="flex gap-3">
                                <svg class="h-5 w-5 shrink-0 text-amber-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                                </svg>
                                <p class="text-sm text-amber-800">{{ __('Changing your own roles or permissions may remove your access.') }}</p>
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            <form method="POST" action="{{ route('users.update', $user) }}" class="space-y-6">
                @csrf
                @method('PATCH')

                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="border-b border-gray-200 px-6 py-4">
                        <h4 class="text-base font-semibold text-gray-900">{{ __('Roles') }}</h4>
                        <p class="mt-1 text-sm text-gray-600">{{ __('Roles grant sets of permissions. Select the roles this user should have.') }}</p>
                    </div>
                    <div class="p-6">
                        <x-input-error class="mb-4" :messages="$errors->get('roles')" />
                        <x-input-error class="mb-4" :messages="$errors->get('roles.*')" />

                        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                            @foreach ($roles as $role)
                                @php
                                    $checked = in_array($role->name, old('roles', $assignedRoles), true);
                                @endphp
                                <label class="relative flex cursor-pointer items-start gap-3 rounded-lg border p-4 transition {{ $checked ? 'border-indigo-300 bg-indigo-50/40' : 'border-gray-200 hover:border-gray-300 hover:bg-gray-50' }} {{ ! $canEdit ? 'cursor-not-allowed opacity-75' : '' }}">
                                    <input
                                        type="checkbox"
                                        name="roles[]"
                                        value="{{ $role->name }}"
                                        class="mt-0.5 rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500"
                                        @checked($checked)
                                        @disabled(! $canEdit)
                                    >
                                    <span class="min-w-0">
                                        <span class="block text-sm font-medium text-gray-900">{{ $role->name }}</span>
                                        <span class="mt-1 block text-xs text-gray-500">{{ __('Role assignment') }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="border-b border-gray-200 px-6 py-4">
                        <h4 class="text-base font-semibold text-gray-900">{{ __('Direct Permissions') }}</h4>
                        <p class="mt-1 text-sm text-gray-600">{{ __('Direct permissions are assigned in addition to permissions granted through roles.') }}</p>
                    </div>
                    <div class="p-6">
                        <x-input-error class="mb-4" :messages="$errors->get('permissions')" />
                        <x-input-error class="mb-4" :messages="$errors->get('permissions.*')" />

                        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                            @foreach ($permissions as $permission)
                                @php
                                    $checked = in_array($permission->name, old('permissions', $assignedPermissions), true);
                                @endphp
                                <label class="relative flex cursor-pointer items-start gap-3 rounded-lg border p-4 transition {{ $checked ? 'border-indigo-300 bg-indigo-50/40' : 'border-gray-200 hover:border-gray-300 hover:bg-gray-50' }} {{ ! $canEdit ? 'cursor-not-allowed opacity-75' : '' }}">
                                    <input
                                        type="checkbox"
                                        name="permissions[]"
                                        value="{{ $permission->name }}"
                                        class="mt-0.5 rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500"
                                        @checked($checked)
                                        @disabled(! $canEdit)
                                    >
                                    <span class="min-w-0">
                                        <span class="block text-sm font-medium text-gray-900">{{ $permission->name }}</span>
                                        <span class="mt-1 block text-xs text-gray-500">{{ __('Direct permission') }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-4 rounded-lg bg-white px-6 py-4 shadow-sm sm:rounded-lg">
                    @if (session('status') === 'user-access-updated')
                        <p
                            x-data="{ show: true }"
                            x-show="show"
                            x-transition
                            x-init="setTimeout(() => show = false, 2000)"
                            class="text-sm font-medium text-green-600"
                        >{{ __('Saved.') }}</p>
                    @endif

                    <a href="{{ route('users.index') }}" class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-xs font-semibold uppercase tracking-widest text-gray-700 shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                        {{ __('Cancel') }}
                    </a>

                    <x-primary-button :disabled="! $canEdit">
                        {{ __('Save Access') }}
                    </x-primary-button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
