<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Enquiry;
use App\Models\Package;
use App\Models\Setting;
use App\Services\GoHighLevel;
use App\Services\SheetsClient;
use App\Services\Recaptcha;
use App\Support\Enquiries;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public const RANGES = [7, 30, 90];

    public function __invoke(Request $request): View
    {
        if (! $request->user('admin')->isAdmin()) {
            return view('admin.editor-home');
        }

        $range = in_array((int) $request->query('range'), self::RANGES, true) ? (int) $request->query('range') : 30;
        $from = now()->subDays($range - 1)->startOfDay();
        $prevFrom = $from->copy()->subDays($range);

        $current = Enquiry::where('created_at', '>=', $from)->get(['id', 'form', 'status', 'package_id', 'first_touch', 'latest_touch', 'created_at']);
        $previous = Enquiry::where('created_at', '>=', $prevFrom)->where('created_at', '<', $from)->get(['id', 'status', 'first_touch', 'latest_touch']);

        $paid = fn (Enquiry $e) => filled($this->touch($e, 'gclid')) || strtolower((string) $this->touch($e, 'utm_medium')) === 'cpc';

        // Enquiries per day, every day of the range present.
        $perDay = $current->groupBy(fn ($e) => $e->created_at->format('Y-m-d'))->map->count();
        $days = collect(range(0, $range - 1))->mapWithKeys(function ($i) use ($from, $perDay) {
            $day = $from->copy()->addDays($i);

            return [$day->format('Y-m-d') => ['label' => $day->format('D j M'), 'count' => (int) ($perDay[$day->format('Y-m-d')] ?? 0)]];
        });

        $top = fn (Collection $items, int $n = 6) => $items->filter()->countBy()->sortDesc()->take($n);
        $won = $current->where('status', 'won')->count();
        $packages = Package::whereIn('id', $current->pluck('package_id')->filter()->unique())->pluck('title', 'id');
        $notify = filled(Setting::get('notification_emails'));

        return view('admin.dashboard', [
            'range' => $range,
            'ranges' => self::RANGES,
            'total' => $current->count(),
            'prevTotal' => $previous->count(),
            'newCount' => Enquiry::where('status', 'new')->count(),
            'stale' => Enquiry::where('status', 'new')->where('created_at', '<', now()->subDay())->count(),
            'paidCount' => $current->filter($paid)->count(),
            'prevPaid' => $previous->filter($paid)->count(),
            'won' => $won,
            'winRate' => $current->count() ? round($won / $current->count() * 100) : 0,
            'days' => $days,
            'maxDay' => max(1, $days->max('count')),
            'byForm' => $current->countBy(fn ($e) => Enquiries::FORMS[$e->form] ?? $e->form)->sortDesc(),
            'bySource' => $top($current->map(fn ($e) => self::sourceLabel($e))),
            'byCampaign' => $top($current->map(fn ($e) => $this->touch($e, 'utm_campaign'))),
            'byPackage' => $top($current->map(fn ($e) => $packages[$e->package_id] ?? null)),
            'statuses' => collect(Enquiry::STATUSES)->mapWithKeys(fn ($s) => [$s => $current->where('status', $s)->count()]),
            'failedSync' => Enquiry::where(fn ($q) => $q->where('ghl_status', 'failed')->orWhere('sheet_status', 'failed'))->count(),
            'publishedPackages' => Package::published()->count(),
            'checks' => [
                ['ok' => Recaptcha::enabled(), 'label' => 'reCAPTCHA keys set', 'hint' => 'Enquiry forms cannot be sent until RECAPTCHA_SITE_KEY and RECAPTCHA_SECRET_KEY are in the .env file.', 'url' => null],
                ['ok' => GoHighLevel::enabled(), 'label' => 'GoHighLevel connected', 'hint' => 'Enquiries are saved here but not sent to the CRM.', 'url' => route('admin.ghl.edit')],
                ['ok' => SheetsClient::configured(), 'label' => 'Google Sheet log connected', 'hint' => 'Enquiries are not being added to the sheet.', 'url' => route('admin.sheets.edit')],
                ['ok' => $notify, 'label' => 'Notification email set', 'hint' => 'Nobody is emailed when an enquiry arrives.', 'url' => route('admin.settings.edit')],
            ],
            'activity' => ActivityLog::latest('id')->take(10)->get(),
            'recent' => Enquiry::with('package')->latest('id')->take(8)->get(),
        ]);
    }

    private function touch(Enquiry $e, string $key): ?string
    {
        $value = ($e->latest_touch[$key] ?? null) ?: ($e->first_touch[$key] ?? null);

        return is_string($value) && $value !== '' ? $value : null;
    }

    /** "google / cpc", the campaign source, the referring site, or "direct": latest touch first. */
    public static function sourceLabel(Enquiry $e): string
    {
        foreach ([$e->latest_touch ?? [], $e->first_touch ?? []] as $touch) {
            if (! empty($touch['utm_source'])) {
                return $touch['utm_source'].(! empty($touch['utm_medium']) ? ' / '.$touch['utm_medium'] : '');
            }
            if (! empty($touch['gclid']) || ! empty($touch['gbraid']) || ! empty($touch['wbraid'])) {
                return 'Google (click id)';
            }
            if (! empty($touch['referrer'])) {
                return parse_url($touch['referrer'], PHP_URL_HOST) ?: 'referral';
            }
        }

        return 'direct';
    }
}
