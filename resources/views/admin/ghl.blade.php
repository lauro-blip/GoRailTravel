@extends('admin.layout')
@section('title', 'GoHighLevel')
@section('heading', 'GoHighLevel connection')
@section('content')
<div class="max-w-3xl space-y-6">
    <div class="adm-card">
        <p class="text-sm">Sync status: <span class="adm-pill {{ $on ? 'bg-green-100 text-green-900' : 'bg-red-100 text-red-900' }}">{{ $on ? 'On' : 'Off' }}</span>
            @unless ($on) Enquiries are saved here but not sent to GoHighLevel until both values below are in the server's <code>.env</code> file.@endunless</p>
        <ul class="mt-3 space-y-1 text-sm">
            <li><span class="adm-pill {{ $tokenSet ? 'bg-green-100 text-green-900' : 'bg-amber-100 text-amber-900' }}">{{ $tokenSet ? 'Set' : 'Missing' }}</span> <code>GHL_API_TOKEN</code> (Private Integration token)</li>
            <li><span class="adm-pill {{ $locationSet ? 'bg-green-100 text-green-900' : 'bg-amber-100 text-amber-900' }}">{{ $locationSet ? 'Set' : 'Missing' }}</span> <code>GHL_LOCATION_ID</code></li>
        </ul>
        <p class="mt-3 text-xs text-muted">For safety these keys live only in <code>.env</code> and are never stored in the database or shown here. In GoHighLevel: Settings &rsaquo; Private Integrations &rsaquo; create an integration with the Contacts and Custom Fields scopes. The Location ID is under Settings &rsaquo; Business Profile.</p>
        @error('ghl')<p class="mt-3 rounded-lg bg-red-50 p-3 text-sm text-red-800" role="alert">{{ $message }}</p>@enderror
    </div>
    <div class="grid grid-cols-3 gap-3">
        <div class="adm-card"><p class="text-sm text-muted">Synced</p><p class="font-display text-3xl font-bold text-navy">{{ $synced }}</p></div>
        <div class="adm-card"><p class="text-sm text-muted">Waiting</p><p class="font-display text-3xl font-bold text-navy">{{ $pending }}</p></div>
        <a class="adm-card hover:border-blue" href="{{ route('admin.enquiries.index', ['sync' => 'failed']) }}"><p class="text-sm text-muted">Failed</p><p class="font-display text-3xl font-bold {{ $failed ? 'text-red-700' : 'text-navy' }}">{{ $failed }}</p></a>
    </div>
    <div class="adm-card">
        <h2 class="font-display text-2xl font-bold text-navy">Test connection</h2>
        <p class="mt-2 text-sm text-muted">Reads the location's custom fields to check the token and Location ID. It creates and changes nothing in GoHighLevel.</p>
        <div class="mt-4 flex flex-wrap gap-2">
            <form method="post" action="{{ route('admin.ghl.test') }}">@csrf<button class="adm-btn" @disabled(! $on)>Test connection</button></form>
            <form method="post" action="{{ route('admin.ghl.setup') }}">@csrf<button class="adm-btn-light" @disabled(! $on)>Create missing fields</button></form>
        </div>
    </div>
    <details class="adm-card">
        <summary class="cursor-pointer font-semibold text-navy">The {{ count($fields) }} custom fields the website fills in</summary>
        <p class="mt-3 text-sm text-muted">Each enquiry is matched to a contact by email and these fields are updated: {{ implode(', ', $fields) }}.</p>
    </details>
</div>
@endsection
