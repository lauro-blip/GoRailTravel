@extends('admin.layout')
@section('title', 'Admin users')
@section('heading', 'Admin users')
@section('actions')<a class="adm-btn" href="{{ route('admin.users.create') }}">Add admin</a>@endsection
@section('content')
    <p class="mb-4 max-w-3xl text-sm text-muted">Everyone listed here can sign in to this area and sees all customer details. Add only people who need it, and ask each one to turn on two-factor sign-in under Settings.</p>
    <div class="adm-card overflow-x-auto !p-0">
        <table class="adm-table">
            <thead><tr><th>Name</th><th>Email</th><th>Two-factor</th><th>Last sign-in</th><th></th></tr></thead>
            <tbody>
                @foreach ($users as $user)
                    <tr>
                        <td class="font-semibold"><a class="text-navy hover:text-blue hover:underline" href="{{ route('admin.users.edit', $user) }}">{{ $user->name }}</a>@if ($user->is(auth('admin')->user()))<span class="adm-pill ml-2 bg-gray-100 text-gray-700">You</span>@endif</td>
                        <td>{{ $user->email }}</td>
                        <td><span class="adm-pill {{ $user->hasTwoFactor() ? 'bg-green-100 text-green-900' : 'bg-amber-100 text-amber-900' }}">{{ $user->hasTwoFactor() ? 'On' : 'Off' }}</span></td>
                        <td class="whitespace-nowrap text-muted">{{ $user->last_login_at?->diffForHumans() ?? 'Never' }}@if ($user->last_login_ip)<span class="block text-xs">{{ $user->last_login_ip }}</span>@endif</td>
                        <td class="text-right"><a class="adm-btn-light" href="{{ route('admin.users.edit', $user) }}">Edit</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection
