<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminUser;
use App\Support\Activity;
use App\Support\Totp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Optional second sign-in step with an authenticator app, plus one-time recovery codes. */
class TwoFactorController extends Controller
{
    // ---- Sign-in challenge (before anyone is signed in) -------------------------------------------------------

    public function challenge(Request $request): View|RedirectResponse
    {
        return $this->pending($request) ? view('admin.two-factor-challenge') : redirect()->route('admin.login');
    }

    public function verify(Request $request, AuthController $auth): RedirectResponse
    {
        $pending = $this->pending($request);
        if (! $pending) {
            return redirect()->route('admin.login');
        }
        $user = AdminUser::findOrFail($pending['id']);
        $key = 'admin-2fa:'.$user->getKey().'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['code' => 'Too many attempts. Sign in again in '.RateLimiter::availableIn($key).' seconds.']);
        }

        $code = trim((string) $request->validate(['code' => ['required', 'string', 'max:40']])['code']);
        if (! $this->codeAccepted($user, $code)) {
            RateLimiter::hit($key, 300);
            Log::warning('Admin two-factor code refused', ['admin' => $user->getKey(), 'ip' => $request->ip()]);
            Activity::log('security', 'failed_sign_in', 'Wrong two-factor code for '.$user->name);
            throw ValidationException::withMessages(['code' => 'That code is not right.']);
        }

        RateLimiter::clear($key);

        return $auth->signIn($request, $user, (bool) $pending['remember']);
    }

    private function pending(Request $request): ?array
    {
        $pending = $request->session()->get('admin_2fa');

        return is_array($pending) && time() - ($pending['at'] ?? 0) < 600 ? $pending : null;
    }

    /** An authenticator code (each can be used once) or an unused recovery code. */
    private function codeAccepted(AdminUser $user, string $code): bool
    {
        $step = Totp::verify($user->two_factor_secret, $code);
        if ($step !== null) {
            return Cache::add('admin-2fa-used:'.$user->getKey().':'.$step, 1, 120);
        }

        $codes = $user->two_factor_recovery_codes ?? [];
        $given = Str::lower(preg_replace('/[\s-]+/', '', $code));
        foreach ($codes as $i => $hash) {
            if (Hash::check($given, $hash)) {
                unset($codes[$i]);
                $user->forceFill(['two_factor_recovery_codes' => array_values($codes)])->save();

                return true;
            }
        }

        return false;
    }

    // ---- Setting it up, turning it off (signed in) ------------------------------------------------------------

    public function setup(Request $request): View|RedirectResponse
    {
        $user = $request->user('admin');
        if ($user->hasTwoFactor()) {
            return redirect()->route('admin.settings.edit');
        }
        $secret = $request->session()->get('admin_2fa_setup') ?: Totp::secret();
        $request->session()->put('admin_2fa_setup', $secret);

        return view('admin.two-factor-setup', [
            'secret' => $secret,
            'uri' => Totp::uri($secret, $user->email, 'Go Rail Travel'),
            'codes' => $request->session()->get('admin_2fa_codes'),
        ]);
    }

    public function enable(Request $request): RedirectResponse
    {
        $user = $request->user('admin');
        $secret = $request->session()->get('admin_2fa_setup');
        $code = (string) $request->validate(['code' => ['required', 'string', 'max:20']])['code'];

        if (! $secret || Totp::verify($secret, $code) === null) {
            throw ValidationException::withMessages(['code' => 'That code is not right. Check the app and try again.']);
        }

        $plain = $this->newRecoveryCodes();
        $user->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_recovery_codes' => array_map(fn ($c) => Hash::make(str_replace('-', '', $c)), $plain),
            'two_factor_confirmed_at' => now(),
        ])->save();
        $request->session()->forget('admin_2fa_setup');
        $request->session()->flash('admin_2fa_codes', $plain);
        Activity::log('security', 'updated', 'Turned on two-factor sign-in');

        return redirect()->route('admin.two-factor.codes');
    }

    public function codes(Request $request): View|RedirectResponse
    {
        $codes = $request->session()->get('admin_2fa_codes');

        return $codes ? view('admin.two-factor-codes', ['codes' => $codes]) : redirect()->route('admin.settings.edit');
    }

    public function regenerate(Request $request): RedirectResponse
    {
        $user = $request->user('admin');
        $request->validate(['current_password' => ['required', 'current_password:admin']]);
        abort_unless($user->hasTwoFactor(), 404);

        $plain = $this->newRecoveryCodes();
        $user->forceFill(['two_factor_recovery_codes' => array_map(fn ($c) => Hash::make(str_replace('-', '', $c)), $plain)])->save();
        $request->session()->flash('admin_2fa_codes', $plain);
        Activity::log('security', 'updated', 'Made new two-factor recovery codes');

        return redirect()->route('admin.two-factor.codes');
    }

    public function disable(Request $request): RedirectResponse
    {
        $user = $request->user('admin');
        $request->validate(['current_password' => ['required', 'current_password:admin']]);
        $user->forceFill(['two_factor_secret' => null, 'two_factor_recovery_codes' => null, 'two_factor_confirmed_at' => null])->save();
        Activity::log('security', 'updated', 'Turned off two-factor sign-in');

        return redirect()->route('admin.settings.edit')->with('status', 'Two-factor sign-in turned off.');
    }

    /** Eight codes like "k3f9a-72xqm", shown once. */
    private function newRecoveryCodes(): array
    {
        return array_map(fn () => Str::lower(Str::random(5).'-'.Str::random(5)), range(1, 8));
    }
}
