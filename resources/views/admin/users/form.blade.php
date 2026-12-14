@extends('admin.layout')
@section('title', 'Admin users')
@section('heading', $user->exists ? $user->name : 'Add an admin')
@section('actions')<a class="adm-btn-light" href="{{ route('admin.users.index') }}">← Admin users</a>@endsection
@section('content')
    <form method="post" action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}" class="adm-card max-w-xl space-y-4" autocomplete="off">
        @csrf
        @if ($user->exists) @method('put') @endif
        <label class="adm-label">Name<input class="adm-input" name="name" value="{{ old('name', $user->name) }}" required></label>
        <label class="adm-label">Email<input class="adm-input" type="email" name="email" value="{{ old('email', $user->email) }}" required autocomplete="off"></label>
        <fieldset>
            <legend class="adm-label">Role</legend>
            @foreach (\App\Models\AdminUser::ROLES as $key => $text)
                <label class="mt-1 flex items-start gap-2 text-sm text-ink"><input type="radio" class="mt-0.5" name="role" value="{{ $key }}" @checked(old('role', $user->role ?? 'editor') === $key)> {{ $text }}</label>
            @endforeach
            @error('role')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
        </fieldset>
        <label class="adm-label">Password @if ($user->exists)(leave blank to keep the current one)@endif<input class="adm-input" type="password" name="password" autocomplete="new-password" @required(! $user->exists)><span class="mt-1 block text-xs font-normal text-muted">At least 12 characters. Share it privately, and ask them to change it after signing in.</span></label>
        <button class="adm-btn">{{ $user->exists ? 'Save' : 'Add admin' }}</button>
    </form>
    @if ($user->exists && ! $user->is(auth('admin')->user()))
        <form method="post" action="{{ route('admin.users.destroy', $user) }}" onsubmit="return confirm('Delete {{ $user->name }}? They will no longer be able to sign in.')" class="mt-6 max-w-xl">
            @csrf @method('delete')
            <button class="adm-btn-light text-red-700">Delete this admin</button>
        </form>
    @endif
@endsection
