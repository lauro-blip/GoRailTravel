<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Extra protection for every /admin page: no caching, no framing, and a sign-out after a quiet spell. */
class AdminSecurity
{
    public function handle(Request $request, Closure $next): Response
    {
        $guard = Auth::guard('admin');

        if ($guard->check()) {
            $idle = (int) config('admin.idle_minutes', 30);
            $last = (int) $request->session()->get('admin_last_activity', time());

            if ($idle > 0 && time() - $last > $idle * 60) {
                $guard->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('admin.login')->withErrors(['email' => 'You were signed out after '.$idle.' minutes of inactivity.']);
            }
            $request->session()->put('admin_last_activity', time());
        }

        $response = $next($request);
        // Any change made here may change the public site: drop the saved copies.
        if (! $request->isMethodSafe() && $response->getStatusCode() < 400) {
            \App\Support\SiteCache::bump();
        }
        $response->headers->set('Cache-Control', 'no-store, private');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'same-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        $response->headers->set('Cross-Origin-Opener-Policy', 'same-origin');

        return $response;
    }
}
