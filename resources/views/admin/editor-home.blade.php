@extends('admin.layout')
@section('title', 'Dashboard')
@section('heading', 'Welcome, '.auth('admin')->user()->name)
@section('content')
    <p class="mb-5 max-w-2xl text-sm text-muted">You can edit the website's content. Changes to published pages go live as soon as you save, so use Save draft and Preview changes first when you are unsure.</p>
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ([['Tour packages', route('admin.resource.index', 'packages'), 'Add or edit tours, prices and itineraries.'], ['Pages', route('admin.resource.index', 'pages'), 'Edit page text and content blocks.'], ['Blog', route('admin.resource.index', 'posts'), 'Write and publish articles.'], ['Menus', route('admin.menus.index'), 'Change the header and footer menus, and mega menus.'], ['Media', route('admin.media.index'), 'Upload and organise pictures.']] as [$label, $url, $text])
            <a href="{{ $url }}" class="adm-card block transition hover:border-blue">
                <span class="block text-base font-bold text-navy">{{ $label }}</span>
                <span class="mt-1 block text-sm text-muted">{{ $text }}</span>
            </a>
        @endforeach
    </div>
@endsection
