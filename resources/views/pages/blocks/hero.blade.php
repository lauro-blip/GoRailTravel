@php
    // "Discover Switzerland" followed by a longer line reads as a badge above the real heading.
    $sub = $hero['subtitle'] ?? null;
    $swap = $sub && mb_strlen($hero['title'] ?? '') < 40 && mb_strlen($sub) < 90;
    $badge = $swap ? $hero['title'] : ($hero['eyebrow'] ?? null);
    $heading = $swap ? $sub : ($hero['title'] ?? $fallback);
    $image = \App\Support\Img::url($hero['bg'] ?? ($hero['images'][0]['src'] ?? null)) ?? $fallbackImage;
@endphp
<section class="relative isolate flex min-h-[420px] items-center overflow-hidden bg-navy text-white md:min-h-[520px]">
    @if ($image)<x-img :src="$image" alt="" eager class="absolute inset-0 -z-20 size-full object-cover" />@endif
    <div class="absolute inset-0 -z-10 bg-gradient-to-r from-navy/80 to-navy/30"></div>
    <div class="mx-auto w-full max-w-[1300px] px-4 py-16">
        <div class="max-w-2xl">
            @if ($badge)<p class="mb-3 inline-block rounded-button bg-orange px-3 py-1.5 text-xs font-bold uppercase tracking-widest">{{ $badge }}</p>@endif
            <h1 class="font-display text-4xl font-bold leading-tight md:text-[52px]">{{ $heading }}</h1>
            @if (! $swap && $sub)<p class="mt-3 font-display text-xl">{{ $sub }}</p>@endif
            @if ($hero['html'] ?? null)<div class="mt-4 text-lg leading-8">{!! \App\Support\Img::html($hero['html']) !!}</div>@endif
            <button type="button" @click="$dispatch('open-quote')" class="mt-6 rounded-button border border-white px-6 py-3 font-semibold hover:bg-white hover:text-navy">{{ $hero['buttons'][0]['text'] ?? 'Speak to an Expert' }}</button>
        </div>
    </div>
</section>
