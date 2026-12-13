<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminUser;
use App\Support\Activity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function show(): View
    {
        return view('admin.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);
        $key = 'admin-login:'.Str::lower($credentials['email']).'|'.$request->ip();
        $ipKey = 'admin-login-ip:'.$request->ip();

        // Five tries per address and person, twenty per address overall (blunts guessing across many accounts).
        if (RateLimiter::tooManyAttempts($key, 5) || RateLimiter::tooManyAttempts($ipKey, 20)) {
            Log::warning('Admin login locked out', ['email' => $credentials['email'], 'ip' => $request->ip()]);
            Activity::log('security', 'locked_out', 'Sign-in locked out after repeated failures for '.$credentials['email']);
            throw ValidationException::withMessages(['email' => 'Too many attempts. Try again in '.max(RateLimiter::availableIn($key), RateLimiter::availableIn($ipKey)).' seconds.']);
        }

        $provider = Auth::guard('admin')->getProvider();
        $user = $provider->retrieveByCredentials(['email' => $credentials['email']]);
        if (! $user || ! $provider->validateCredentials($user, $credentials)) {
            RateLimiter::hit($key, 300);
            RateLimiter::hit($ipKey, 900);
            Log::warning('Admin login failed', ['email' => $credentials['email'], 'ip' => $request->ip()]);
            if ($user) {
                Activity::log('security', 'failed_sign_in', 'Wrong password for '.$user->name.' ('.$user->email.')');
            }
            throw ValidationException::withMessages(['email' => 'Those details are not recognised.']);
        }

        RateLimiter::clear($key);

        if ($user->hasTwoFactor()) {
            // The password was right; the code comes next. Nothing is signed in yet.
            $request->session()->regenerate();
            $request->session()->put('admin_2fa', ['id' => $user->getKey(), 'remember' => $request->boolean('remember'), 'at' => time()]);

            return redirect()->route('admin.two-factor.challenge');
        }

        return $this->signIn($request, $user, $request->boolean('remember'));
    }

    public function signIn(Request $request, AdminUser $user, bool $remember): RedirectResponse
    {
        Auth::guard('admin')->login($user, $remember);
        $request->session()->regenerate();
        $request->session()->forget('admin_2fa');
        $user->forceFill(['last_login_at' => now(), 'last_login_ip' => $request->ip()])->save();
        Activity::log('security', 'signed_in', $user->name.' signed in');

        return redirect()->intended(route('admin.dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Activity::log('security', 'signed_out', ($request->user('admin')?->name ?? 'Someone').' signed out');
        Auth::guard('admin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}
