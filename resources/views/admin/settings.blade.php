@extends('admin.layout')
@section('title', 'Settings')
@section('content')
    <h1 class="mb-4 text-2xl font-bold text-navy">Settings</h1>
    <form method="post" action="{{ route('admin.settings.update') }}" class="adm-card max-w-2xl space-y-3">
        @csrf @method('put')
        @foreach ($fields as $key => [$label])
            <label class="adm-label">{{ $label }}<input class="adm-input" name="{{ $key }}" value="{{ old($key, $values[$key] ?? '') }}"></label>
        @endforeach
        <button class="adm-btn">Save settings</button>
    </form>
    <p class="mt-3 max-w-2xl text-sm text-muted">API keys (reCAPTCHA, GoHighLevel) are kept in the server's .env file, not here.</p>
    <form method="post" action="{{ route('admin.password.update') }}" class="adm-card mt-6 max-w-2xl space-y-3">
        @csrf @method('put')
        <h2 class="font-bold text-navy">Change your password</h2>
        <label class="adm-label">Current password<input class="adm-input" type="password" name="current_password" autocomplete="current-password" required></label>
        <label class="adm-label">New password (12 characters or more)<input class="adm-input" type="password" name="password" autocomplete="new-password" required></label>
        <label class="adm-label">Repeat new password<input class="adm-input" type="password" name="password_confirmation" autocomplete="new-password" required></label>
        <button class="adm-btn">Change password</button>
    </form>
@endsection
