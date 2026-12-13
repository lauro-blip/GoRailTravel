@extends('admin.layout')
@section('title', 'Two-factor sign-in')
@section('content')
    <form method="post" action="{{ route('admin.two-factor.verify') }}" class="space-y-4 rounded-2xl bg-white p-8 shadow-2xl">
        @csrf
        <div class="text-center">
            <p class="font-display text-2xl font-bold leading-none text-navy">Check your authenticator app</p>
            <p class="mt-2 text-sm text-muted">Enter the 6-digit code, or one of your recovery codes.</p>
        </div>
        <label class="adm-label">Code<input class="adm-input text-center text-xl tracking-widest" name="code" inputmode="text" autocomplete="one-time-code" required autofocus></label>
        <button class="adm-btn w-full !py-2.5">Verify</button>
        <p class="text-center text-sm"><a class="text-blue underline" href="{{ route('admin.login') }}">Back to sign in</a></p>
    </form>
@endsection
