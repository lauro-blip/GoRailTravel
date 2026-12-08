<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Enquiry;
use App\Models\Package;
use App\Services\GoHighLevel;
use App\Services\Recaptcha;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        return view('admin.dashboard', [
            'counts' => Enquiry::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'week' => Enquiry::where('created_at', '>=', now()->subDays(7))->count(),
            'failed' => Enquiry::where('ghl_status', 'failed')->count(),
            'recent' => Enquiry::latest()->take(10)->get(),
            'packages' => Package::published()->count(),
            'recaptcha' => Recaptcha::enabled(),
            'ghl' => GoHighLevel::enabled(),
        ]);
    }
}
