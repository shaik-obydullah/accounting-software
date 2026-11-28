<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function edit(): View
    {
        $defaults = Setting::defaults();

        return view('settings.edit', [
            'settings' => [
                'currency' => Setting::get('currency', $defaults['currency']),
            ],
            'currencyOptions' => Setting::currencyOptions(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'currency' => ['required', 'string', 'in:'.implode(',', array_keys(Setting::currencyOptions()))],
        ]);

        Setting::set('currency', $validated['currency']);

        return redirect()
            ->route('settings.edit')
            ->with('status', 'settings-updated');
    }
}
