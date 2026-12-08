@extends('layouts.app')

@section('content')
    @include('pages.blocks.hero')
    <div class="mx-auto grid max-w-[1200px] gap-10 px-4 py-14 lg:grid-cols-[1fr_1.4fr]">
        <div class="space-y-5">
            <h2 class="font-display text-3xl font-bold text-navy">Get in touch</h2>
            @if ($phone)<p><strong class="block">Call now</strong><a class="text-blue underline" href="{{ $tel }}">{{ $phone }}</a></p>@endif
            @if ($settings['phone_international'] ?? null)<p><strong class="block">International</strong>{{ $settings['phone_international'] }}</p>@endif
            @if ($settings['email'] ?? null)<p><strong class="block">Email</strong><a class="text-blue underline" href="mailto:{{ $settings['email'] }}">{{ $settings['email'] }}</a></p>@endif
            @if ($settings['address'] ?? null)<p><strong class="block">Address</strong>{{ $settings['address'] }}</p>@endif
        </div>
        <x-enquiry-form form="contact" id="page-form" :context="$context" submit="Send message" />
    </div>
    @foreach ($blocks as $index => $block)
        @include('pages.blocks.block')
    @endforeach
@endsection
