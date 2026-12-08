<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class SettingController extends Controller
{
    /** key => [label, validation] */
    public const FIELDS = [
        'brand_name' => ['Brand name', 'required|string|max:100'],
        'legal_name' => ['Legal company name (used in the consent wording)', 'nullable|string|max:150'],
        'phone' => ['Phone', 'nullable|string|max:40'],
        'phone_international' => ['International phone', 'nullable|string|max:40'],
        'email' => ['Public email', 'nullable|email|max:150'],
        'address' => ['Address', 'nullable|string|max:300'],
        'facebook_url' => ['Facebook link', 'nullable|url:https|max:300'],
        'logo' => ['Logo path', 'nullable|string|max:300|starts_with:/'],
        'gtm_id' => ['Google Tag Manager ID (GTM-XXXXXXX)', 'nullable|regex:/^GTM-[A-Z0-9]+$/'],
        'notification_emails' => ['Send new-enquiry notices to (comma separated)', 'nullable|string|max:500'],
    ];

    public function edit(): View
    {
        return view('admin.settings', ['fields' => self::FIELDS, 'values' => Setting::pluck('value', 'key')]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate(array_map(fn ($f) => $f[1], self::FIELDS));
        foreach (array_keys(self::FIELDS) as $key) {
            Setting::updateOrCreate(['key' => $key], ['value' => $data[$key] ?? null]);
        }

        return back()->with('status', 'Settings saved.');
    }

    public function password(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password:admin'],
            'password' => ['required', 'confirmed', Password::min(12)],
        ]);
        Auth::guard('admin')->user()->update(['password' => $data['password']]);

        return back()->with('status', 'Password changed.');
    }
}
