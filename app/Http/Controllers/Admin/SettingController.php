<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Support\Activity;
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
        'notification_emails' => ['Send new-enquiry notices to (comma separated)', 'nullable|string|max:500'],
    ];

    public function edit(): View
    {
        return view('admin.settings', ['fields' => self::FIELDS, 'values' => Setting::pluck('value', 'key')]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate(array_map(fn ($f) => $f[1], self::FIELDS));
        $before = Setting::pluck('value', 'key')->all();
        foreach (array_keys(self::FIELDS) as $key) {
            Setting::updateOrCreate(['key' => $key], ['value' => $data[$key] ?? null]);
        }
        $changes = Activity::compare($before, array_map(fn ($key) => $data[$key] ?? null, array_combine(array_keys(self::FIELDS), array_keys(self::FIELDS))));
        if ($changes) {
            Activity::log('settings', 'updated', 'Changed site settings ('.implode(', ', array_keys($changes)).')', null, route('admin.settings.edit'), $changes);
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

        Activity::log('security', 'updated', 'Changed their own password');

        return back()->with('status', 'Password changed.');
    }
}
