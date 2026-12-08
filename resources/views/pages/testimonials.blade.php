@extends('layouts.app')

@section('content')
    <section class="bg-navy px-4 py-16 text-center text-white"><h1 class="font-display text-5xl font-bold">Testimonials</h1></section>
    <div class="mx-auto grid max-w-[1200px] gap-5 px-4 py-14 md:grid-cols-3">
        @forelse ($testimonials as $item)
            <figure class="rounded-card bg-navy p-6 text-white">
                <blockquote>“{{ $item->body }}”</blockquote>
                <figcaption class="mt-4 text-sm"><strong>{{ $item->author }}</strong> {{ $item->review_date }}</figcaption>
            </figure>
        @empty
            <p class="text-center md:col-span-3">Guest reviews will appear here soon.</p>
        @endforelse
    </div>
@endsection
