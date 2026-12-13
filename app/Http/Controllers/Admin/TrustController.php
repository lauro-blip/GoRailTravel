<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\Recaptcha;
use App\Support\Activity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Admin > Trust & tracking: the tracking IDs the site loads, and whether the spam check is on. Keys and secrets stay in .env. */
class TrustController extends Controller
{
    /** key => [label, help, validation] */
    public const FIELDS = [
        'gtm_id' => ['Google Tag Manager ID', 'GTM-XXXXXXX. Leave blank to keep Tag Manager off. When it is on, enquiry events go to its data layer.', 'nullable|regex:/^GTM-[A-Z0-9]+$/'],
        'google_ads_id' => ['Google Ads tag ID', 'AW-123456789, for conversion tracking without Tag Manager. Leave blank if you use Tag Manager, to avoid counting twice.', 'nullable|regex:/^AW-[0-9]+$/'],
        'meta_pixel_id' => ['Meta (Facebook / Instagram) Pixel ID', 'Digits only. Used for remarketing and the Lead event after an enquiry. Leave blank for off.', 'nullable|regex:/^[0-9]{6,20}$/'],
        'clarity_id' => ['Microsoft Clarity project ID', 'Free heatmaps and recordings, from clarity.microsoft.com. Leave blank for off.', 'nullable|regex:/^[a-z0-9]{6,20}$/i'],
    ];

    public function edit(): View
    {
        return view('admin.trust', [
            'fields' => self::FIELDS,
            'values' => Setting::pluck('value', 'key'),
            'recaptcha' => Recaptcha::enabled(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate(array_map(fn ($f) => $f[2], self::FIELDS));
        $before = Setting::pluck('value', 'key')->all();
        foreach (array_keys(self::FIELDS) as $key) {
            Setting::updateOrCreate(['key' => $key], ['value' => $data[$key] ?? null]);
        }
        $changes = Activity::compare($before, array_map(fn ($k) => $data[$k] ?? null, array_combine(array_keys(self::FIELDS), array_keys(self::FIELDS))));
        if ($changes) {
            Activity::log('settings', 'updated', 'Changed tracking IDs ('.implode(', ', array_keys($changes)).')', null, route('admin.trust.edit'), $changes);
        }

        return back()->with('status', 'Saved.');
    }
}
