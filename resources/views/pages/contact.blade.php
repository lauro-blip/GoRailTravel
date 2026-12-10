@extends('layouts.app')

@section('content')
    @include('pages.blocks.hero', ['survey' => false])
    @php($intro = $blocks[0] ?? [])
    <div class="mx-auto grid max-w-[1200px] items-start gap-10 px-4 py-14 lg:grid-cols-2">
        <div class="text-navy">
            @if ($intro['title'] ?? null)<p class="eyebrow mb-2">{{ \App\Support\Eyebrow::for($intro['title'], null) ?? 'Get in Touch' }}</p><h2 class="font-display text-3xl font-bold leading-tight">{{ $intro['title'] }}</h2>@endif
            @if ($intro['html'] ?? null)
                <div class="prose-site mt-4 text-ink">{!! \App\Support\Img::html($intro['html']) !!}</div>
            @else
                @if ($phone)<p class="mt-4"><a class="text-blue underline" href="{{ $tel }}">{{ $phone }}</a></p>@endif
                @if ($settings['email'] ?? null)<p><a class="text-blue underline" href="mailto:{{ $settings['email'] }}">{{ $settings['email'] }}</a></p>@endif
            @endif
        </div>
        <x-enquiry-form form="contact" id="page-form" :context="$context" submit="Send message" />
    </div>
    @foreach (array_slice($blocks, 1) as $index => $block)
        @include('pages.blocks.block')
    @endforeach
@endsection
