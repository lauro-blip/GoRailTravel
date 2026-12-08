@extends('layouts.app')

@section('content')
    @include('pages.blocks.hero')

    @php
        // The package grid goes where the previous page had it: under its "packages / journeys" heading.
        $slot = collect($blocks)->search(fn ($b) => ! array_intersect_key($b, array_flip(['cards', 'faqs', 'html', 'bullets']))
            && preg_match('/package|journey|tour|vacation|trip/i', ($b['title'] ?? '').' '.($b['eyebrow'] ?? '')));
        $packageHeading = $slot === false ? ['title' => 'Rail Packages'] : $blocks[$slot];
        $slot = $slot === false ? min(1, count($blocks) - 1) : $slot;
        $placed = false;
    @endphp

    @if ($intro && ! $blocks)
        <section class="px-4 py-10"><p class="mx-auto max-w-4xl text-center text-lg leading-8">{{ $intro }}</p></section>
    @endif

    @foreach ($blocks as $index => $block)
        @include('pages.blocks.block')
        @if ($packages && $index === $slot)
            @include('pages.packages')
            @php($placed = true)
        @endif
    @endforeach

    @if ($packages && ! $placed)
        @include('pages.packages')
    @endif

    @if ($children->isNotEmpty())
        <section class="px-4 py-12">
            <div class="mx-auto max-w-[1300px] text-center">
                <h2 class="font-display text-3xl font-bold text-navy">Explore destinations</h2>
                <ul class="mt-6 flex flex-wrap justify-center gap-3">
                    @foreach ($children as $child)<li><a href="{{ $child->path() }}" class="btn-outline">{{ $child->name }}</a></li>@endforeach
                </ul>
            </div>
        </section>
    @endif

    @if ($showForm)
        <section class="bg-[#f6f4ef] px-4 py-14" id="enquire">
            <div class="mx-auto max-w-2xl rounded-card bg-white p-5 shadow-card sm:p-8">
                <h2 class="mb-1 text-center font-display text-3xl font-bold text-navy">Enquire Now!</h2>
                <p class="mb-6 text-center">Check availability and start your booking…</p>
                <x-enquiry-form :form="$formType" id="page-form" :context="$context" />
            </div>
        </section>
        @include('pages.guides')
    @endif
@endsection
