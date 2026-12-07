<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function edit(): View
    {
        return view('settings.edit', [
            'settings' => [
                'company_name' => Setting::companyName(),
                'country' => Setting::country(),
                'currency' => Setting::currencyCode(),
                'date_time_format' => Setting::dateTimeFormat(),
                'tax_registered' => Setting::taxRegistered(),
                'tax_label' => Setting::taxLabel(),
                'tax_registration_number' => Setting::taxRegistrationNumber() ?? '',
                'default_tax_rate' => Setting::defaultTaxRate(),
                'vat_filing_frequency' => Setting::vatFilingFrequency(),
                'default_payment_terms' => Setting::defaultPaymentTerms(),
                'invoice_number_prefix' => Setting::invoiceNumberPrefix(),
            ],
            'currencyOptions' => Setting::currencyOptions(),
            'dateTimeFormats' => Setting::dateTimeFormats(),
            'countryOptions' => Setting::countryOptions(),
            'taxLabelOptions' => Setting::taxLabelOptions(),
            'vatFilingFrequencies' => Setting::vatFilingFrequencies(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'company_name' => ['required', 'string', 'max:255'],
            'country' => ['required', 'string', Rule::in(array_keys(Setting::countryOptions()))],
            'currency' => ['required', 'string', Rule::in(array_keys(Setting::currencyOptions()))],
            'date_time_format' => ['required', 'string', Rule::in(array_keys(Setting::dateTimeFormats()))],
            'tax_registered' => ['required', 'boolean'],
            'tax_label' => ['required', 'string', Rule::in(array_keys(Setting::taxLabelOptions()))],
            'tax_registration_number' => ['nullable', 'string', 'max:50'],
            'default_tax_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'vat_filing_frequency' => ['required', 'string', Rule::in(array_keys(Setting::vatFilingFrequencies()))],
            'default_payment_terms' => ['required', 'integer', 'min:0', 'max:365'],
            'invoice_number_prefix' => ['required', 'string', 'max:20'],
        ]);

        Setting::set('company_name', trim($validated['company_name']));
        Setting::set('country', $validated['country']);
        Setting::set('currency', $validated['currency']);
        Setting::set('date_time_format', $validated['date_time_format']);
        Setting::set('tax_registered', $request->boolean('tax_registered') ? '1' : '0');
        Setting::set('tax_label', $validated['tax_label']);
        Setting::set('tax_registration_number', trim((string) ($validated['tax_registration_number'] ?? '')));
        Setting::set('default_tax_rate', number_format((float) $validated['default_tax_rate'], 2, '.', ''));
        Setting::set('vat_filing_frequency', $validated['vat_filing_frequency']);
        Setting::set('default_payment_terms', (string) $validated['default_payment_terms']);
        Setting::set('invoice_number_prefix', trim($validated['invoice_number_prefix']));

        return redirect()
            ->route('settings.edit')
            ->with('status', 'settings-updated');
    }
}
