@extends('admin.layout')
@section('title', 'Google Sheet')
@section('heading', 'Google Sheet log')
@section('content')
<div class="max-w-3xl space-y-6">
    <div class="adm-card">
        <p class="text-sm">Sheet log: <span class="adm-pill {{ $on ? 'bg-green-100 text-green-900' : 'bg-red-100 text-red-900' }}">{{ $on ? 'On' : 'Off' }}</span>
            @unless ($on) Enquiries are saved here but not added to the sheet until both values below are in the server's <code>.env</code> file.@endunless</p>
        <ul class="mt-3 space-y-1 text-sm">
            <li><span class="adm-pill {{ $urlSet ? 'bg-green-100 text-green-900' : 'bg-amber-100 text-amber-900' }}">{{ $urlSet ? 'Set' : 'Missing' }}</span> <code>GOOGLE_SHEET_WEBHOOK_URL</code> (the Apps Script web app address)</li>
            <li><span class="adm-pill {{ $secretSet ? 'bg-green-100 text-green-900' : 'bg-amber-100 text-amber-900' }}">{{ $secretSet ? 'Set' : 'Missing' }}</span> <code>GOOGLE_SHEET_SECRET</code></li>
        </ul>
        <p class="mt-3 text-sm text-muted">Every enquiry is added as a new row, one tab per form: {{ implode(', ', $tabs) }}. All stored fields are included, with the consent record and every UTM and click-ID value. Set-up takes about 3 minutes: see <code>docs/reference/GOOGLE_SHEET.md</code>. The secret lives only in <code>.env</code>.</p>
        @error('sheets')<p class="mt-3 rounded-lg bg-red-50 p-3 text-sm text-red-800" role="alert">{{ $message }}</p>@enderror
    </div>
    <div class="grid grid-cols-2 gap-3">
        <div class="adm-card"><p class="text-sm text-muted">Added to the sheet</p><p class="font-display text-3xl font-bold text-navy">{{ $synced }}</p></div>
        <a class="adm-card hover:border-blue" href="{{ route('admin.enquiries.index', ['sync' => 'failed']) }}"><p class="text-sm text-muted">Failed</p><p class="font-display text-3xl font-bold {{ $failed ? 'text-red-700' : 'text-navy' }}">{{ $failed }}</p></a>
    </div>
    <div class="adm-card">
        <h2 class="font-display text-2xl font-bold text-navy">Send a test row</h2>
        <p class="mt-2 text-sm text-muted">Adds one labelled row to a "Connection test" tab in your sheet.</p>
        <form method="post" action="{{ route('admin.sheets.test') }}" class="mt-4">@csrf<button class="adm-btn" @disabled(! $on)>Send a test row</button></form>
    </div>
</div>
@endsection
