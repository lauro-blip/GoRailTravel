<?php

namespace App\Http\Controllers;

use App\Http\Requests\EnquiryRequest;
use App\Services\EnquiryService;
use Illuminate\Http\RedirectResponse;

class EnquiryController extends Controller
{
    public function __invoke(EnquiryRequest $request, EnquiryService $service): RedirectResponse
    {
        // Bots fill every box, including the one people never see: pretend it worked and keep nothing.
        if ($request->filled('website')) {
            return redirect()->away(url('/thank-you').'/');
        }

        $enquiry = $service->create($request->validated(), $request);

        return redirect()->away(url('/thank-you').'/')
            ->with('enquiry', ['id' => $enquiry->id, 'form' => $enquiry->form, 'package' => $enquiry->package?->title]);
    }
}
