<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Settings') }}
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="w-full px-3 sm:px-5 lg:px-6">
            @if (session('status') === 'settings-updated')
                <div class="mb-4 rounded-md border border-green-200 bg-green-50 p-4" role="alert">
                    <div class="flex items-start gap-3">
                        <svg class="mt-0.5 h-5 w-5 shrink-0 text-green-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <div>
                            <p class="text-sm font-medium text-green-800">{{ __('Settings saved') }}</p>
                            <p class="mt-1 text-sm text-green-700">{{ __('Your changes have been updated successfully.') }}</p>
                        </div>
                    </div>
                </div>
            @endif

            <div class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-200">
                <form method="POST" action="{{ route('settings.update') }}">
                    @csrf
                    @method('PUT')

                    <div>
                        <h3 class="text-base font-semibold text-gray-900">{{ __('General') }}</h3>
                        <p class="mt-1 text-sm text-gray-500">{{ __('Basic application settings.') }}</p>
                    </div>

                    <div class="mt-5 max-w-md">
                        <x-input-label for="currency" :value="__('Currency')" />
                        <select id="currency" name="currency" class="mt-2 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            @foreach ($currencyOptions as $code => $label)
                                <option value="{{ $code }}" @selected(old('currency', $settings['currency']) === $code)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('currency')" class="mt-2" />
                    </div>

                    <div class="mt-3 max-w-md">
                        <x-input-label for="date_time_format" :value="__('Date & Time Format')" />
                        <select id="date_time_format" name="date_time_format" class="mt-2 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            @foreach ($dateTimeFormats as $format => $label)
                                <option value="{{ $format }}" @selected(old('date_time_format', $settings['date_time_format']) === $format)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <p class="mt-1 text-xs text-gray-500">{{ __('Used for dates and timestamps throughout the application.') }}</p>
                        <x-input-error :messages="$errors->get('date_time_format')" class="mt-2" />
                    </div>

                    <div class="mt-8 flex justify-end">
                        <x-primary-button>{{ __('Save Settings') }}</x-primary-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
