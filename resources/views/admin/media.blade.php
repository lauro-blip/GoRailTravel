@extends('admin.layout')
@section('title', 'Media')
@section('heading', 'Media library')
@section('content')
    <form method="post" action="{{ route('admin.media.store') }}" enctype="multipart/form-data" class="adm-card mb-4 flex flex-wrap items-center gap-3">
        @csrf
        <input type="file" name="files[]" multiple accept="image/jpeg,image/png,image/webp,image/gif" required aria-label="Images to upload">
        <button class="adm-btn">Upload</button>
        <span class="text-sm text-muted">Up to 10 images, 8 MB each. Saved as WebP.</span>
    </form>
    <form class="mb-4 flex gap-2"><input class="adm-input !mt-0 max-w-xs" name="q" value="{{ request()->query('q') }}" placeholder="Search" aria-label="Search"><button class="adm-btn-light">Search</button></form>
    <div x-data="bulkSelect" @change="refresh()">
    <label class="mb-2 flex items-center gap-2 text-sm"><input type="checkbox" data-select-all @change="toggleAll($event)" class="size-4 accent-blue"> Select all on this page</label>
    <ul class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ($media as $item)
            <li class="adm-card relative !p-3">
                <input type="checkbox" name="ids[]" value="{{ $item->id }}" form="bulk-form" aria-label="Select image" class="absolute left-5 top-5 size-5 accent-blue">
                <img src="/storage/{{ $item->variants[640] ?? $item->path }}" alt="{{ $item->alt }}" loading="lazy" class="aspect-[4/3] w-full rounded object-cover">
                <input class="adm-input !text-xs" readonly value="/storage/{{ $item->path }}" aria-label="Image path" onclick="this.select()">
                <form method="post" action="{{ route('admin.media.update', $item) }}" class="mt-1 space-y-1">
                    @csrf @method('put')
                    @foreach (['alt' => 'Description (alt text)', 'credit' => 'Credit', 'licence' => 'Licence'] as $key => $label)<input class="adm-input !text-xs" name="{{ $key }}" value="{{ $item->{$key} }}" placeholder="{{ $label }}" aria-label="{{ $label }}">@endforeach
                    <button class="adm-btn-light">Save</button>
                </form>
                <form method="post" action="{{ route('admin.media.destroy', $item) }}" onsubmit="return confirm('Delete this image?')" class="mt-1">@csrf @method('delete')<button class="adm-btn-light text-red-700">Delete</button></form>
            </li>
        @endforeach
    </ul>
    @include('admin.partials.bulk-bar', ['url' => route('admin.media.bulk'), 'actions' => ['delete' => 'Delete selected']])
    </div>
    <div class="mt-4">{{ $media->links('admin.pagination') }}</div>
@endsection
