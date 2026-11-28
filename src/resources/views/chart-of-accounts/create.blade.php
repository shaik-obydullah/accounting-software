<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Add Account') }}</h2>
    </x-slot>

    <div class="py-6">
        <div class="w-full px-3 sm:px-5 lg:px-6">
            <div class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-200">
                <form method="POST" action="{{ route('chart-of-accounts.store') }}">
                    @csrf
                    @include('chart-of-accounts._form')
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
