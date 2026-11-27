<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Profile') }}
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="w-full px-3 sm:px-5 lg:px-6 space-y-6">
            <div class="p-4 sm:p-6 bg-white shadow sm:rounded-lg">
                @include('profile.partials.update-profile-information-form')
            </div>

            <div class="p-4 sm:p-6 bg-white shadow sm:rounded-lg">
                @include('profile.partials.update-password-form')
            </div>
        </div>
    </div>
</x-app-layout>
