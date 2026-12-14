@extends('admin.layout')
@section('title', 'Settings')
@section('content')
    @if (auth('admin')->user()->isAdmin())
    <form method="post" action="{{ route('admin.settings.update') }}" class="adm-card max-w-2xl space-y-3">
        @csrf @method('put')
        @foreach ($fields as $key => [$label])
            <label class="adm-label">{{ $label }}<input class="adm-input" name="{{ $key }}" value="{{ old($key, $values[$key] ?? '') }}"></label>
        @endforeach
        <button class="adm-btn">Save settings</button>
    </form>
    <p class="mt-3 max-w-2xl text-sm text-muted">API keys (reCAPTCHA, GoHighLevel) are kept in the server's .env file, not here.</p>
    @else
        <p class="max-w-2xl text-sm text-muted">Signed in as {{ auth('admin')->user()->name }} (editor). Site settings are for admins; you can change your own password and two-factor sign-in here.</p>
    @endif
    <form method="post" action="{{ route('admin.password.update') }}" class="adm-card mt-6 max-w-2xl space-y-3">
        @csrf @method('put')
        <h2 class="font-bold text-navy">Change your password</h2>
        <label class="adm-label">Current password<input class="adm-input" type="password" name="current_password" autocomplete="current-password" required></label>
        <label class="adm-label">New password (12 characters or more)<input class="adm-input" type="password" name="password" autocomplete="new-password" required></label>
        <label class="adm-label">Repeat new password<input class="adm-input" type="password" name="password_confirmation" autocomplete="new-password" required></label>
        <button class="adm-btn">Change password</button>
    </form>
    @php($tfUser = auth('admin')->user())
    <section class="adm-card mt-6 max-w-2xl space-y-3" aria-labelledby="tf-h">
        <h2 id="tf-h" class="font-bold text-navy">Two-factor sign-in</h2>
        @if ($tfUser->hasTwoFactor())
            <p class="text-sm"><span class="adm-pill bg-green-100 text-green-900">On</span> A code from your authenticator app is needed at every sign-in. {{ count($tfUser->two_factor_recovery_codes ?? []) }} recovery codes left.</p>
            <form method="post" action="{{ route('admin.two-factor.regenerate') }}" class="flex flex-wrap items-end gap-3">
                @csrf
                <label class="adm-label">Current password<input class="adm-input" type="password" name="current_password" autocomplete="current-password" required></label>
                <button class="adm-btn-light">Make new recovery codes</button>
                <button class="adm-btn-light text-red-700" formaction="{{ route('admin.two-factor.disable') }}" name="_method" value="DELETE" onclick="return confirm('Turn two-factor sign-in off?')">Turn off</button>
            </form>
        @else
            <p class="text-sm text-muted">Add a second step at sign-in: a 6-digit code from an authenticator app on your phone. Strongly recommended, because this area holds customer details.</p>
            <a class="adm-btn" href="{{ route('admin.two-factor.setup') }}">Set up</a>
        @endif
        @if ($tfUser->last_login_at)<p class="text-xs text-muted">Last sign-in: {{ $tfUser->last_login_at->format('j M Y H:i') }}@if ($tfUser->last_login_ip) from {{ $tfUser->last_login_ip }}@endif</p>@endif
    </section>
@endsection
