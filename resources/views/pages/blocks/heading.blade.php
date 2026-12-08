@if (($block['title'] ?? null) || ($block['eyebrow'] ?? null))
    <header class="mb-8 text-center">
        @if ($block['eyebrow'] ?? null)<p class="eyebrow mb-2">{{ $block['eyebrow'] }}</p>@endif
        @if ($block['title'] ?? null)<h2 class="font-display text-3xl font-bold leading-tight md:text-[44px]">{{ $block['title'] }}</h2>@endif
        @if ($block['subtitle'] ?? null)<p class="mx-auto mt-3 max-w-3xl font-display text-lg">{{ $block['subtitle'] }}</p>@endif
    </header>
@endif
