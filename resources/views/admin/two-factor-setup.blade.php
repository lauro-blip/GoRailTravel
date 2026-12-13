@extends('admin.layout')
@section('title', 'Two-factor sign-in')
@section('heading', 'Turn on two-factor sign-in')
@section('actions')<a class="adm-btn-light" href="{{ route('admin.settings.edit') }}">← Settings</a>@endsection
@section('content')
    <div class="adm-card max-w-2xl space-y-4">
        <ol class="list-decimal space-y-3 pl-5 text-sm">
            <li>Open an authenticator app (Google Authenticator, Microsoft Authenticator, 1Password, Authy…) and add an account by <b>entering a setup key</b>.</li>
            <li>
                Key: <code class="rounded bg-[#f2f4f7] px-2 py-1 text-base font-bold tracking-widest" id="tf-secret">{{ implode(' ', str_split($secret, 4)) }}</code>
                <span class="block text-muted">Account: {{ auth('admin')->user()->email }} · Type: time-based · Or open this link on a phone that has the app: <a class="break-all text-blue underline" href="{{ $uri }}">{{ \Illuminate\Support\Str::limit($uri, 60) }}</a></span>
            </li>
            <li>Type the 6-digit code the app shows to finish.</li>
        </ol>
        <form method="post" action="{{ route('admin.two-factor.enable') }}" class="flex flex-wrap items-end gap-3">
            @csrf
            <label class="adm-label">6-digit code<input class="adm-input w-40 text-center text-xl tracking-widest" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="7" required autofocus></label>
            <button class="adm-btn">Turn on</button>
        </form>
    </div>
@endsection
