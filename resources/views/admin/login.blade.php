@extends('admin.layout')
@section('title', 'Sign in')
@section('content')
    <form method="post" action="{{ route('admin.login') }}" class="space-y-4 rounded-2xl bg-white p-8 shadow-2xl">
        @csrf
        <div class="text-center">
            <p class="font-display text-3xl font-bold leading-none text-navy">Go Rail Travel</p>
            <p class="mt-1 font-condensed text-xs font-semibold uppercase tracking-[0.2em] text-orange-ink">Admin</p>
        </div>
        <label class="adm-label">Email<input class="adm-input" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"></label>
        <label class="adm-label">Password<input class="adm-input" type="password" name="password" required autocomplete="current-password"></label>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remember" value="1" class="accent-blue"> Keep me signed in</label>
        <button class="adm-btn w-full !py-2.5">Sign in</button>
    </form>
@endsection
