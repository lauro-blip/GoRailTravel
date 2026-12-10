@extends('layouts.app')

@section('content')
    @include('pages.blocks.hero', ['survey' => $survey])
    {{-- Only reviews the owner has verified are shown. --}}
    @if ($testimonials->isNotEmpty() && ! collect($blocks)->contains('widget', 'testimonials'))
        <div class="mx-auto grid max-w-[1200px] gap-5 px-4 py-14 md:grid-cols-3">
            @foreach ($testimonials as $item)
                <figure class="rounded-card bg-navy p-6 text-white">
                    <blockquote>“{{ $item->body }}”</blockquote>
                    <figcaption class="mt-4 text-sm"><strong>{{ $item->author }}</strong> {{ $item->review_date }}</figcaption>
                </figure>
            @endforeach
        </div>
    @endif
    @foreach ($blocks as $index => $block)
        @include('pages.blocks.block')
    @endforeach
@endsection
