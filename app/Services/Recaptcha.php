<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/** reCAPTCHA v2 checkbox, verified on the server. Anything unexpected counts as a failure. */
class Recaptcha
{
    public static function enabled(): bool
    {
        return filled(config('services.recaptcha.site_key')) && filled(config('services.recaptcha.secret'));
    }

    public function passes(?string $token, ?string $ip): bool
    {
        if (! self::enabled() || blank($token)) {
            return false;
        }

        try {
            return Http::asForm()->timeout(10)->post('https://www.google.com/recaptcha/api/siteverify', [
                'secret' => config('services.recaptcha.secret'),
                'response' => $token,
                'remoteip' => $ip,
            ])->json('success') === true;
        } catch (Throwable $e) {
            Log::warning('reCAPTCHA check could not be completed: '.$e->getMessage());

            return false;
        }
    }
}
