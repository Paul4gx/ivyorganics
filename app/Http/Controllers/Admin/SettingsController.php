<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    public function edit()
    {
        $settings = collect(Setting::KEYS)->mapWithKeys(fn ($key) => [$key => Setting::get($key)])->all();

        return view('admin.settings.edit', compact('settings'));
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'free_delivery_ngn' => 'nullable|numeric|min:1|max:100000000',
            'free_delivery_usd' => 'nullable|numeric|min:1|max:1000000',
            'delivery_estimate_ng' => 'nullable|string|max:100',
            'delivery_estimate_intl' => 'nullable|string|max:100',
            'brand_story' => 'nullable|string|max:3000',
            'ga4_id' => ['nullable', 'string', 'regex:/^G-[A-Z0-9]{4,20}$/'],
            'meta_pixel_id' => ['nullable', 'string', 'regex:/^\d{6,20}$/'],
        ], [
            'ga4_id.regex' => 'The Google Analytics ID should look like G-XXXXXXXXXX.',
            'meta_pixel_id.regex' => 'The Meta Pixel ID should be numbers only.',
        ]);

        Setting::put(collect(Setting::KEYS)->mapWithKeys(fn ($key) => [$key => $validated[$key] ?? null])->all());

        return redirect()->route('admin.settings.edit')->with('success', 'Settings saved.');
    }
}
