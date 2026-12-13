<?php

namespace App\Http\Controllers;

use App\Models\Subscriber;
use App\Support\Activity;
use App\Services\Recaptcha;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class SubscribeController extends Controller
{
    public function __invoke(Request $request, Recaptcha $recaptcha): RedirectResponse
    {
        $done = fn () => back()->with('subscribed', true)->withFragment('newsletter');

        // The hidden box is only ever filled by bots.
        if ($request->filled('website')) {
            return $done();
        }

        $validator = Validator::make($request->all(), ['newsletter_email' => ['required', 'string', 'email:rfc', 'max:190']],
            [], ['newsletter_email' => 'email address']);
        $validator->after(function ($validator) use ($request, $recaptcha) {
            if ($validator->errors()->isEmpty() && ! $recaptcha->passes($request->input('g-recaptcha-response'), $request->ip())) {
                $validator->errors()->add('captcha', 'Please complete the "I\'m not a robot" check and try again.');
            }
        });
        if ($validator->fails()) {
            return back()->withErrors($validator, 'newsletter')->withInput()->withFragment('newsletter');
        }

        // The same answer whether or not the address was already on the list.
        $subscriber = Subscriber::firstOrCreate(
            ['email' => mb_strtolower($request->string('newsletter_email')->trim())],
            ['page_url' => mb_substr((string) url()->previous(), 0, 2000), 'ip_address' => $request->ip()],
        );
        if ($subscriber->wasRecentlyCreated) {
            Activity::log('website', 'received', 'New newsletter sign-up: '.$subscriber->email, $subscriber->email, route('admin.subscribers.index'));
        }

        return $done();
    }
}
