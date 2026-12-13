<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Enquiry;
use App\Services\GoHighLevel;
use App\Support\Activity;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Throwable;

/** Admin > GoHighLevel: connection status and a safe test. The token and location ID stay in .env, never in the database. */
class GhlController extends Controller
{
    public function edit(): View
    {
        return view('admin.ghl', [
            'on' => GoHighLevel::enabled(),
            'tokenSet' => filled(config('services.ghl.token')),
            'locationSet' => filled(config('services.ghl.location_id')),
            'failed' => Enquiry::where('ghl_status', 'failed')->count(),
            'pending' => Enquiry::where('ghl_status', 'pending')->count(),
            'synced' => Enquiry::where('ghl_status', 'synced')->count(),
            'fields' => array_keys(GoHighLevel::fieldDefinitions()),
        ]);
    }

    /** Reads the location's custom fields. Creates and changes nothing. */
    public function test(GoHighLevel $ghl): RedirectResponse
    {
        try {
            $fields = $ghl->customFields();
        } catch (Throwable $e) {
            return back()->withErrors(['ghl' => $e->getMessage()]);
        }
        $missing = array_diff(array_keys(GoHighLevel::fieldDefinitions()), array_keys($fields));
        Activity::log('settings', 'tested', 'Tested the GoHighLevel connection');

        return back()->with('status', 'Connected. '.count($fields).' custom fields in the location'.($missing ? '; '.count($missing).' website fields are missing, use "Create missing fields".' : '; all website fields are there.'));
    }

    public function setup(GoHighLevel $ghl): RedirectResponse
    {
        try {
            $created = $ghl->createMissingFields();
        } catch (Throwable $e) {
            return back()->withErrors(['ghl' => $e->getMessage()]);
        }
        Activity::log('settings', 'updated', 'Created '.count($created).' missing GoHighLevel custom fields');

        return back()->with('status', count($created).' custom fields created in GoHighLevel.');
    }
}
