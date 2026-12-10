@extends('layouts.app')

@section('content')
    @if ($splitHero)
        {{-- The destinations page opened with words beside a picture rather than a banner. --}}
        <section class="px-4 py-16 text-navy md:py-24">
            <div class="mx-auto grid max-w-[1300px] items-center gap-10 md:grid-cols-2 lg:gap-16">
                <div>
                    <h1 class="font-display text-4xl font-bold leading-tight md:text-[52px]">{{ $hero['title'] ?? $fallback }}</h1>
                    <div class="prose-site mt-6 text-ink">{!! \App\Support\Img::html($hero['html'] ?? '') !!}</div>
                </div>
                @if ($picture = \App\Support\Img::url($hero['images'][0]['src'] ?? ($hero['bg'] ?? null)))<x-img :src="$picture" alt="" eager class="aspect-[16/9] w-full rounded-card object-cover" />@endif
            </div>
        </section>
    @else
        @include('pages.blocks.hero', ['survey' => $survey])
    @endif

    @php
        // The package grid goes where the previous page had it: under its "packages / journeys" heading.
        // A block that marks where the old grid sat wins over guessing from its heading.
        $marked = collect($blocks)->search(fn ($b) => ($b['widget'] ?? null) === 'packages');
        $slot = $marked !== false ? $marked : collect($blocks)->search(fn ($b) => ! array_intersect_key($b, array_flip(['cards', 'faqs', 'html', 'bullets']))
            && preg_match('/package|journey|tour|vacation|trip/i', ($b['title'] ?? '').' '.($b['eyebrow'] ?? '')));
        // Country pages say exactly where their tours go.
        $allTours = collect($blocks)->contains('widget', 'tours');
        $packageHeading = $slot === false ? ['title' => 'Rail Packages'] : $blocks[$slot];
        $slot = $slot === false ? min(1, count($blocks) - 1) : $slot;
        $placed = false;
    @endphp

    @if ($intro && ! $blocks)
        <section class="px-4 py-10"><p class="mx-auto max-w-4xl text-center text-lg leading-8">{{ $intro }}</p></section>
    @endif

    @foreach ($blocks as $index => $block)
        @if (($block['widget'] ?? null) === 'tours')
            @if ($packages)
                @include('pages.blocks.tours')
                @php($placed = true)
            @endif
        @else
            @if (! ($packages && $index === $marked && ! isset($block['cards'])))
                @include('pages.blocks.block')
            @endif
            @if ($packages && ! $allTours && $index === $slot)
                @include('pages.packages')
                @php($placed = true)
            @endif
        @endif
    @endforeach

    @if ($packages && ! $placed)
        @include('pages.packages')
    @endif

    @if ($children->isNotEmpty())
        <section class="px-4 py-12">
            <div class="mx-auto max-w-[1300px] text-center">
                <p class="eyebrow mb-2">Where to Go</p>
                <h2 class="font-display text-3xl font-bold text-navy">Explore destinations</h2>
                <ul class="mt-6 flex flex-wrap justify-center gap-3">
                    @foreach ($children as $child)<li><a href="{{ $child->path() }}" class="btn-outline">{{ $child->name }}</a></li>@endforeach
                </ul>
            </div>
        </section>
    @endif
@endsection
