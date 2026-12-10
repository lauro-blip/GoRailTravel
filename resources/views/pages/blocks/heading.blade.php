@php($eyebrow ??= $block['eyebrow'] ?? \App\Support\Eyebrow::for($block['title'] ?? null, $fallback ?? null))
@if (($block['title'] ?? null) || $eyebrow)
    <header class="mb-8 text-center">
        @if ($eyebrow)<p class="eyebrow mb-3">{{ $eyebrow }}</p>@endif
        @if ($block['title'] ?? null)<h2 class="block-title">{!! \App\Support\Headline::html($block['title']) !!}</h2>@endif
        @if ($block['subtitle'] ?? null)<p class="eyebrow-sub">{{ $block['subtitle'] }}</p>@endif
    </header>
@endif
