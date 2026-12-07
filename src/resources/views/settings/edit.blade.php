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

            @if ($errors->any())
                <div class="mb-4 rounded-md bg-red-50 p-4 text-sm text-red-700">
                    <ul class="list-disc space-y-1 pl-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('settings.update') }}">
                @csrf
                @method('PUT')

                <div class="space-y-6">
                    <div class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-200">
                        <div>
                            <h3 class="text-base font-semibold text-gray-900">{{ __('General') }}</h3>
                            <p class="mt-1 text-sm text-gray-500">{{ __('Company identity, base currency and date display.') }}</p>
                        </div>

                        <div class="mt-5 grid gap-5 md:grid-cols-2">
                            <div>
                                <x-input-label for="company_name" :value="__('Company name')" />
                                <x-text-input id="company_name" name="company_name" type="text" class="mt-2 block w-full" :value="old('company_name', $settings['company_name'])" required />
                                <x-input-error :messages="$errors->get('company_name')" class="mt-2" />
                            </div>

                            <div>
                                <x-input-label for="country" :value="__('Country')" />
                                <select id="country" name="country" class="mt-2 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                    @foreach ($countryOptions as $code => $label)
                                        <option value="{{ $code }}" @selected(old('country', $settings['country']) === $code)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('country')" class="mt-2" />
                            </div>

                            <div>
                                <x-input-label for="currency" :value="__('Base currency')" />
                                <select id="currency" name="currency" class="mt-2 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                    @foreach ($currencyOptions as $code => $label)
                                        <option value="{{ $code }}" @selected(old('currency', $settings['currency']) === $code)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                <p class="mt-1 text-xs text-gray-500">{{ __('Used for reports, formatting and as the default on new invoices.') }}</p>
                                <x-input-error :messages="$errors->get('currency')" class="mt-2" />
                            </div>

                            <div>
                                <x-input-label for="date_time_format" :value="__('Date & Time Format')" />
                                <select id="date_time_format" name="date_time_format" class="mt-2 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                    @foreach ($dateTimeFormats as $format => $label)
                                        <option value="{{ $format }}" @selected(old('date_time_format', $settings['date_time_format']) === $format)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                <p class="mt-1 text-xs text-gray-500">{{ __('Used for dates and timestamps throughout the application.') }}</p>
                                <x-input-error :messages="$errors->get('date_time_format')" class="mt-2" />
                            </div>
                        </div>
                    </div>

                    <div class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-200">
                        <div>
                            <h3 class="text-base font-semibold text-gray-900">{{ __('Tax') }}</h3>
                            <p class="mt-1 text-sm text-gray-500">{{ __('Registration details and defaults used on invoices, expenses and tax reports.') }}</p>
                        </div>

                        <div class="mt-5 grid gap-5 md:grid-cols-2">
                            <div>
                                <x-input-label for="tax_label" :value="__('Tax label')" />
                                <select id="tax_label" name="tax_label" class="mt-2 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                    @foreach ($taxLabelOptions as $label => $description)
                                        <option value="{{ $label }}" @selected(old('tax_label', $settings['tax_label']) === $label)>{{ $description }}</option>
                                    @endforeach
                                </select>
                                <p class="mt-1 text-xs text-gray-500">{{ __('Shown on forms and reports instead of the generic "VAT" wording.') }}</p>
                                <x-input-error :messages="$errors->get('tax_label')" class="mt-2" />
                            </div>

                            <div>
                                <x-input-label for="tax_registration_number" :value="__('Tax registration number')" />
                                <x-text-input id="tax_registration_number" name="tax_registration_number" type="text" class="mt-2 block w-full" :value="old('tax_registration_number', $settings['tax_registration_number'])" placeholder="{{ __('Optional') }}" />
                                <x-input-error :messages="$errors->get('tax_registration_number')" class="mt-2" />
                            </div>

                            <div>
                                <x-input-label for="default_tax_rate" :value="__('Default tax rate (%)')" />
                                <x-text-input id="default_tax_rate" name="default_tax_rate" type="number" step="0.01" min="0" max="100" class="mt-2 block w-full" :value="old('default_tax_rate', $settings['default_tax_rate'])" required />
                                <p class="mt-1 text-xs text-gray-500">{{ __('Prefills the tax rate on new invoice lines.') }}</p>
                                <x-input-error :messages="$errors->get('default_tax_rate')" class="mt-2" />
                            </div>

                            <div>
                                <x-input-label for="vat_filing_frequency" :value="__('Tax filing frequency')" />
                                <select id="vat_filing_frequency" name="vat_filing_frequency" class="mt-2 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                    @foreach ($vatFilingFrequencies as $frequency => $label)
                                        <option value="{{ $frequency }}" @selected(old('vat_filing_frequency', $settings['vat_filing_frequency']) === $frequency)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                <p class="mt-1 text-xs text-gray-500">{{ __('Sets the default period on the tax return report.') }}</p>
                                <x-input-error :messages="$errors->get('vat_filing_frequency')" class="mt-2" />
                            </div>

                            <div class="md:col-span-2">
                                <label class="inline-flex items-center gap-2 text-sm text-gray-700">
                                    <input type="hidden" name="tax_registered" value="0">
                                    <input type="checkbox" name="tax_registered" value="1" class="rounded border-gray-300 text-indigo-600 shadow-sm" @checked(old('tax_registered', $settings['tax_registered']))>
                                    {{ __('The company is registered for tax') }}
                                </label>
                                <p class="mt-1 text-xs text-gray-500">{{ __('Keep this off if you are not registered and do not charge or reclaim tax.') }}</p>
                                <x-input-error :messages="$errors->get('tax_registered')" class="mt-2" />
                            </div>
                        </div>
                    </div>

                    <div class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-200">
                        <div>
                            <h3 class="text-base font-semibold text-gray-900">{{ __('Invoicing') }}</h3>
                            <p class="mt-1 text-sm text-gray-500">{{ __('Defaults applied when creating a new sales invoice.') }}</p>
                        </div>

                        <div class="mt-5 grid gap-5 md:grid-cols-2">
                            <div>
                                <x-input-label for="invoice_number_prefix" :value="__('Invoice number prefix')" />
                                <x-text-input id="invoice_number_prefix" name="invoice_number_prefix" type="text" maxlength="20" class="mt-2 block w-full" :value="old('invoice_number_prefix', $settings['invoice_number_prefix'])" required />
                                <p class="mt-1 text-xs text-gray-500">{{ __('Example: INV-0001. The number is still editable on each invoice.') }}</p>
                                <x-input-error :messages="$errors->get('invoice_number_prefix')" class="mt-2" />
                            </div>

                            <div>
                                <x-input-label for="default_payment_terms" :value="__('Default payment terms (days)')" />
                                <x-text-input id="default_payment_terms" name="default_payment_terms" type="number" min="0" max="365" step="1" class="mt-2 block w-full" :value="old('default_payment_terms', $settings['default_payment_terms'])" required />
                                <p class="mt-1 text-xs text-gray-500">{{ __('Used to prefill the invoice due date.') }}</p>
                                <x-input-error :messages="$errors->get('default_payment_terms')" class="mt-2" />
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mt-6 flex justify-end">
                    <x-primary-button>{{ __('Save Settings') }}</x-primary-button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
