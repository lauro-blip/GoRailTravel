<div x-data="swipe">
    <div x-ref="track" @scroll.passive="sync()" tabindex="0" role="region" aria-label="Trending vacations" class="swipe grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($trending as $package)
            <x-package-card :package="$package" />
        @endforeach
    </div>
    <x-swipe-dots />
</div>

@if ($trending->hasPages())
    @php
        $last = $trending->lastPage();
        $current = $trending->currentPage();
        $pages = collect([1, $last, $current - 1, $current, $current + 1])->filter(fn ($n) => $n >= 1 && $n <= $last)->unique()->sort()->values();
        $item = 'grid size-11 place-items-center rounded-button border font-semibold transition';
    @endphp
    <nav class="mt-10 flex flex-wrap items-center justify-center gap-2" aria-label="Trending vacations pages">
        @if ($trending->onFirstPage())
            <span class="{{ $item }} cursor-not-allowed border-black/10 text-navy/30" aria-hidden="true"><x-icon name="chevron-left" class="size-5" /></span>
        @else
            <a href="{{ $trending->previousPageUrl() }}" data-page rel="prev" class="{{ $item }} border-blue bg-blue text-white hover:bg-navy" aria-label="Previous page"><x-icon name="chevron-left" class="size-5" /></a>
        @endif

        @foreach ($pages as $n)
            @if (! $loop->first && $n - $pages[$loop->index - 1] > 1)<span class="px-1 text-navy/60" aria-hidden="true">&hellip;</span>@endif
            @if ($n === $current)
                <span class="{{ $item }} border-orange bg-orange text-navy" aria-current="page"><span class="sr-only">Page </span>{{ $n }}</span>
            @else
                <a href="{{ $trending->url($n) }}" data-page class="{{ $item }} border-black/15 bg-white text-navy hover:border-blue hover:text-blue" aria-label="Page {{ $n }}">{{ $n }}</a>
            @endif
        @endforeach

        @if ($trending->hasMorePages())
            <a href="{{ $trending->nextPageUrl() }}" data-page rel="next" class="{{ $item }} border-blue bg-blue text-white hover:bg-navy" aria-label="Next page"><x-icon name="chevron-right" class="size-5" /></a>
        @else
            <span class="{{ $item }} cursor-not-allowed border-black/10 text-navy/30" aria-hidden="true"><x-icon name="chevron-right" class="size-5" /></span>
        @endif
    </nav>
@endif
