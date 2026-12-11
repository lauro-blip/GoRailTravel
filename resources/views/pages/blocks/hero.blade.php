@php
    // "Discover Switzerland" followed by a longer line reads as a badge above the real heading.
    $sub = $hero['subtitle'] ?? null;
    $title = $hero['title'] ?? '';
    // A line typed in capitals was a badge however long it is.
    $swap = $sub && mb_strlen($sub) < 90 && (mb_strlen($title) < 40 || $title === mb_strtoupper($title));
    $badge = $swap ? $hero['title'] : ($hero['eyebrow'] ?? null);
    $heading = $swap ? $sub : ($hero['title'] ?? $fallback);
    $button = $hero['buttons'][0]['text'] ?? null;
    // "Search 100s of deals" was a banner over a centred hero, shown while that figure is confirmed.
    $deals = $button && preg_match('/deals/i', $button);
    $banner = $deals && \App\Models\Claim::visible()->where('key', 'deals')->exists() ? $button : null;
    $button = $deals ? null : $button;
    // A page whose own copy has no button is centred, as before.
    $centred = $hero && (! $button || ($centre ?? false));
    // The scrolling strip overlaps the bottom 60px of the hero, so the content is lifted clear of it.
    $ticker = filled($hero['ticker'] ?? null);
    $image = \App\Support\Img::url($hero['bg'] ?? ($hero['images'][0]['src'] ?? null)) ?? $fallbackImage;
@endphp
<section class="relative isolate flex min-h-[460px] items-center overflow-hidden bg-navy text-white md:min-h-[600px]">
    @if ($image)<x-img :src="$image" alt="" eager class="absolute inset-0 -z-20 size-full object-cover" />@endif
    <div class="absolute inset-0 -z-10 bg-gradient-to-r from-navy/80 to-navy/30"></div>
    <div class="mx-auto grid w-full max-w-[1300px] items-center gap-10 px-4 pt-16 lg:gap-16 md:pt-24 {{ $ticker ? 'pb-32 md:pb-40' : 'pb-16 md:pb-24' }} {{ $centred ? 'justify-items-center text-center' : (($survey ?? false) ? 'lg:grid-cols-2' : '') }}">
        <div class="{{ $centred ? 'max-w-4xl' : 'max-w-2xl' }}">
            @if ($badge)<p class="mb-5 inline-block rounded-button bg-orange text-navy px-3 py-1.5 text-xs font-bold uppercase tracking-widest">{{ $badge }}</p>@endif
            <h1 class="font-display text-4xl font-bold leading-[1.15] md:text-[52px]">{{ $heading }}</h1>
            @if (! $swap && $sub)<p class="mt-5 font-display text-xl leading-relaxed">{{ $sub }}</p>@endif
            @if ($hero['html'] ?? null)<div class="mt-6 space-y-3 text-lg leading-8">{!! \App\Support\Img::html($hero['html']) !!}</div>@endif
            @if ($banner)<button type="button" @click="$dispatch('open-quote')" class="mt-8 bg-blue px-10 py-2 font-condensed text-2xl font-semibold">{{ $banner }}</button>@endif
            @php($target = $hero['buttons'][0]['url'] ?? null)
            @if ($button && str_starts_with((string) $target, '/'))
                <a href="{{ $target }}" class="mt-8 inline-block rounded-button border border-white px-7 py-3.5 font-semibold hover:bg-white hover:text-navy">{{ $button }}</a>
            @elseif (! $centred)
                <button type="button" @click="$dispatch('open-quote')" class="mt-8 rounded-button border border-white px-7 py-3.5 font-semibold hover:bg-white hover:text-navy">{{ $button ?: 'Speak to an Expert' }}</button>
            @endif
        </div>
        @if ($survey ?? false)
            @include('partials.season-survey', ['class' => 'w-full max-w-[600px]'.($centred ? '' : ' lg:justify-self-end')])
        @endif
    </div>
</section>
{{-- Figures under the hero. The three trust badges were only shown on phones on the previous site. --}}
@php($facts = array_values(array_filter($hero['cards'] ?? [], fn ($c) => ! preg_match('/^(trusted by 10|rated 4|tailored luxury since)/i', $c['title']))))
@if (count($facts) > 2)
    <ul class="grid gap-6 bg-navy px-4 py-8 text-center text-sm font-semibold text-white sm:grid-cols-2 lg:grid-cols-4">
        @foreach ($facts as $fact)<li class="flex flex-col items-center gap-2"><x-icon name="check" class="size-5 text-orange" />{{ $fact['title'] }}</li>@endforeach
    </ul>
@endif
@if ($hero['ticker'] ?? null)
    @include('pages.blocks.ticker', ['items' => $hero['ticker']])
@endif
