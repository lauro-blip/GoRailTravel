@extends('admin.layout')
@section('title', 'Sign in')
@section('content')
    <form method="post" action="{{ route('admin.login') }}" class="adm-card mx-auto mt-12 max-w-sm space-y-4">
        @csrf
        <h1 class="text-xl font-bold text-navy">Sign in</h1>
        <label class="adm-label">Email<input class="adm-input" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"></label>
        <label class="adm-label">Password<input class="adm-input" type="password" name="password" required autocomplete="current-password"></label>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remember" value="1"> Keep me signed in</label>
        <button class="adm-btn w-full justify-center">Sign in</button>
    </form>
@endsection
