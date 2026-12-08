<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/** Remembers how a visitor arrived: the first visit is kept, the latest campaign is updated. */
class CaptureAttribution
{
    public const KEYS = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'gclid', 'gbraid', 'wbraid'];

    public const FIRST = 'grt_first_touch';

    public const LATEST = 'grt_latest_touch';

    private const MINUTES = 60 * 24 * 30;

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('GET') && ! $request->is('admin', 'admin/*', 'up', '*.xml', '*.txt')) {
            $this->capture($request);
        }

        return $next($request);
    }

    private function capture(Request $request): void
    {
        $campaign = [];
        foreach (self::KEYS as $key) {
            $value = $request->query($key);
            if (is_string($value) && $value !== '') {
                $campaign[$key] = Str::limit($value, 200, '');
            }
        }

        $referrer = (string) $request->headers->get('referer');
        $external = $referrer !== '' && parse_url($referrer, PHP_URL_HOST) !== $request->getHost();

        $touch = $campaign + [
            'referrer' => $external ? Str::limit($referrer, 500, '') : null,
            'landing_page' => Str::limit($request->getSchemeAndHttpHost().$request->getPathInfo(), 500, ''),
            'at' => now()->toIso8601String(),
        ];

        if (! $request->cookie(self::FIRST)) {
            $this->remember($request, self::FIRST, $touch);
            $this->remember($request, self::LATEST, $touch);
        } elseif ($campaign || $external) {
            $this->remember($request, self::LATEST, $touch);
        }
    }

    private function remember(Request $request, string $name, array $touch): void
    {
        Cookie::queue($name, json_encode($touch), self::MINUTES);
    }

    public static function read(Request $request, string $name): ?array
    {
        $value = json_decode((string) $request->cookie($name), true);

        return is_array($value) ? $value : null;
    }
}
