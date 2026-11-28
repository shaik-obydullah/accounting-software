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
        $defaults = Setting::defaults();

        return view('settings.edit', [
            'settings' => [
                'currency' => Setting::get('currency', $defaults['currency']),
                'date_time_format' => Setting::dateTimeFormat(),
            ],
            'currencyOptions' => Setting::currencyOptions(),
            'dateTimeFormats' => Setting::dateTimeFormats(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'currency' => ['required', 'string', Rule::in(array_keys(Setting::currencyOptions()))],
            'date_time_format' => ['required', 'string', Rule::in(array_keys(Setting::dateTimeFormats()))],
        ]);

        Setting::set('currency', $validated['currency']);
        Setting::set('date_time_format', $validated['date_time_format']);

        return redirect()
            ->route('settings.edit')
            ->with('status', 'settings-updated');
    }
}
