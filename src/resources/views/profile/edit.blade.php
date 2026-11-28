<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Profile') }}
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="w-full max-w-4xl px-3 sm:px-5 lg:px-6 space-y-6">
            <div class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-200 sm:p-8">
                @include('profile.partials.update-profile-information-form')
            </div>

            <div class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-200 sm:p-8">
                @include('profile.partials.update-password-form')
            </div>
        </div>
    </div>
</x-app-layout>
