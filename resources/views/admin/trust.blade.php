@extends('admin.layout')
@section('title', 'Trust & tracking')
@section('heading', 'Trust & tracking')
@section('content')
<div class="max-w-2xl space-y-6">
    <div class="adm-card">
        <h2 class="font-bold text-navy">Spam protection</h2>
        <p class="mt-2 text-sm"><span class="adm-pill {{ $recaptcha ? 'bg-green-100 text-green-900' : 'bg-red-100 text-red-900' }}">{{ $recaptcha ? 'On' : 'Off' }}</span>
            @if ($recaptcha) The reCAPTCHA check is protecting every form. @else Enquiry forms cannot be sent until <code>RECAPTCHA_SITE_KEY</code> and <code>RECAPTCHA_SECRET_KEY</code> are added to the server's <code>.env</code> file. @endif</p>
        <p class="mt-2 text-xs text-muted">Keys are kept in <code>.env</code> only, never in the database.</p>
    </div>
    <form method="post" action="{{ route('admin.trust.update') }}" class="adm-card space-y-4">
        @csrf @method('put')
        <h2 class="font-bold text-navy">Tracking</h2>
        <p class="text-sm text-muted">Each tool loads on every public page only when its ID is filled in. Leave blank to keep it off. Only add what you are actually using.</p>
        @foreach ($fields as $key => [$label, $help])
            <label class="adm-label">{{ $label }}<input class="adm-input font-mono" name="{{ $key }}" value="{{ old($key, $values[$key] ?? '') }}" spellcheck="false" autocomplete="off"><span class="mt-1 block text-xs font-normal text-muted">{{ $help }}</span></label>
        @endforeach
        <button class="adm-btn">Save</button>
    </form>
</div>
@endsection
