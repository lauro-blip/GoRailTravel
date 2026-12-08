@extends('layouts.app')

@section('title', $title)

@push('head')<meta name="robots" content="noindex">@endpush

@section('content')
    <div class="mx-auto max-w-3xl px-4 py-24">
        <h1 class="font-display text-4xl font-bold text-navy">{{ $title }}</h1>
        <p class="mt-4">Content is imported. The page design is built in the next phase.</p>
    </div>
@endsection
