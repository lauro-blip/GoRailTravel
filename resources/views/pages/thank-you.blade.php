@extends('layouts.app')

@section('content')
    <div class="mx-auto max-w-2xl px-4 py-24 text-center">
        <h1 class="font-display text-5xl font-bold text-navy">Thank you</h1>
        <p class="mt-5 text-lg">{{ session('enquiry') ? 'Your enquiry has been received.' : 'If you have just sent us an enquiry, we have it.' }} Our travel specialists will contact you.</p>
        @if ($phone)<p class="mt-3">Need us sooner? Call <a class="text-blue underline" href="{{ $tel }}">{{ $phone }}</a>.</p>@endif
        <a href="/" class="btn-primary mt-8">Back to home</a>
    </div>
@endsection
