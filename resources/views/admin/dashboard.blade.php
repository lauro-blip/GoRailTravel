@extends('admin.layout')
@section('title', 'Dashboard')
@section('content')
    <h1 class="mb-4 text-2xl font-bold text-navy">Dashboard</h1>
    @unless ($recaptcha)<p class="mb-3 rounded bg-amber/30 p-3 text-sm"><strong>Enquiry forms cannot be sent:</strong> add RECAPTCHA_SITE_KEY and RECAPTCHA_SECRET_KEY to the .env file.</p>@endunless
    @unless ($ghl)<p class="mb-3 rounded bg-black/5 p-3 text-sm">GoHighLevel is not connected. Enquiries are still saved here.</p>@endunless
    <div class="grid grid-cols-2 gap-3 md:grid-cols-4">
        @foreach (['New enquiries' => $counts['new'] ?? 0, 'Last 7 days' => $week, 'CRM sync failures' => $failed, 'Published packages' => $packages] as $label => $number)
            <div class="adm-card"><p class="text-sm text-muted">{{ $label }}</p><p class="text-3xl font-bold text-navy">{{ $number }}</p></div>
        @endforeach
    </div>
    <div class="adm-card mt-4 overflow-x-auto">
        <h2 class="mb-2 font-bold text-navy">Latest enquiries</h2>
        @include('admin.enquiries.table', ['enquiries' => $recent])
    </div>
@endsection
