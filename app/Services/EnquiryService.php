<?php

namespace App\Services;

use App\Http\Middleware\CaptureAttribution;
use App\Jobs\SyncEnquiryToGhl;
use App\Jobs\SyncEnquiryToSheet;
use App\Models\Enquiry;
use App\Models\Setting;
use App\Support\Activity;
use App\Support\Enquiries;
use App\Support\Phone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

/** The one place every form on the site is saved through. */
class EnquiryService
{
    public function create(array $data, Request $request): Enquiry
    {
        $answers = array_filter(
            array_intersect_key($data, array_flip(Enquiries::fields($data['form']))),
            fn ($value) => $value !== null && $value !== ''
        );

        $enquiry = Enquiry::create([
            'form' => $data['form'],
            'status' => 'new',
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'],
            'email' => Str::lower($data['email']),
            'phone' => Phone::e164($data['country_code'], $data['phone']),
            'package_id' => $data['package_id'] ?? null,
            'country_id' => $data['country_id'] ?? null,
            'city_id' => $data['city_id'] ?? null,
            'region_id' => $data['region_id'] ?? null,
            'answers' => $answers,
            'consent' => true,
            'consent_text' => Enquiries::consentText(),
            'consent_version' => Enquiries::CONSENT_VERSION,
            'consented_at' => now(),
            'ip_address' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 1000, ''),
            'page_url' => Str::limit((string) ($data['page_url'] ?? $request->headers->get('referer')), 1900, ''),
            'first_touch' => CaptureAttribution::read($request, CaptureAttribution::FIRST),
            'latest_touch' => CaptureAttribution::read($request, CaptureAttribution::LATEST),
        ]);

        Activity::log('website', 'received', 'New enquiry #'.$enquiry->id.' from '.$enquiry->first_name.' '.$enquiry->last_name.' ('.(Enquiries::FORMS[$enquiry->form] ?? $enquiry->form).')', '#'.$enquiry->id.' '.$enquiry->first_name.' '.$enquiry->last_name, route('admin.enquiries.show', $enquiry));
        $this->notify($enquiry);
        SyncEnquiryToGhl::queueFor($enquiry);
        SyncEnquiryToSheet::queueFor($enquiry);

        return $enquiry;
    }

    /** The enquiry is already saved, so a mail problem is only logged. */
    private function notify(Enquiry $enquiry): void
    {
        $to = array_filter(array_map('trim', explode(',', (string) Setting::get('notification_emails'))));
        if (! $to) {
            return;
        }

        try {
            Mail::raw(
                "A new enquiry arrived from the website.\n\n".route('admin.enquiries.show', $enquiry),
                fn ($mail) => $mail->to($to)->subject('New website enquiry #'.$enquiry->id)
            );
        } catch (Throwable $e) {
            report($e);
        }
    }
}
