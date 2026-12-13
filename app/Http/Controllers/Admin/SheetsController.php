<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Enquiry;
use App\Services\SheetsClient;
use App\Support\Activity;
use App\Support\Enquiries;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Throwable;

/** Admin > Google Sheet: status and a test row. The web app address and secret stay in .env. */
class SheetsController extends Controller
{
    public function edit(): View
    {
        return view('admin.sheets', [
            'on' => SheetsClient::configured(),
            'urlSet' => filled(config('services.sheets.url')),
            'secretSet' => filled(config('services.sheets.secret')),
            'failed' => Enquiry::where('sheet_status', 'failed')->count(),
            'synced' => Enquiry::where('sheet_status', 'synced')->count(),
            'tabs' => array_values(Enquiries::FORMS),
        ]);
    }

    /** Writes one clearly labelled row to a "Connection test" tab. */
    public function test(): RedirectResponse
    {
        if (! SheetsClient::configured()) {
            return back()->withErrors(['sheets' => 'Set GOOGLE_SHEET_WEBHOOK_URL and GOOGLE_SHEET_SECRET in .env first.']);
        }

        try {
            (new SheetsClient)->send('Connection test', ['Enquiry ID' => 'test-'.now()->format('YmdHis'), 'Sent At' => now()->format('Y-m-d H:i:s'), 'Note' => 'Test row from the website admin. Safe to delete.']);
        } catch (Throwable $e) {
            return back()->withErrors(['sheets' => $e->getMessage()]);
        }
        Activity::log('settings', 'tested', 'Sent a test row to the Google Sheet');

        return back()->with('status', 'Connected. A test row was added to the "Connection test" tab of your sheet.');
    }
}
