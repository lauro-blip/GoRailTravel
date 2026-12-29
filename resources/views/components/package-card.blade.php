@props(['package'])
@php
    $image = \App\Support\Img::url($package->gallery[0] ?? null) ?? \App\Support\Img::url($package->social_image);
    $path = $package->path();
    $countries = $package->relationLoaded('countries') ? $package->countries->pluck('name') : collect();
    $quote = '{ package: '.$package->id.', title: '.\Illuminate\Support\Js::from($package->title).', nights: '.(int) ($package->nights ?: max(0, (int) $package->duration_days - 1)).', country: '.\Illuminate\Support\Js::from($countries->count() === 1 ? $countries->first() : null).' }';
@endphp
<article {{ $attributes->merge(['class' => 'group/card flex flex-col overflow-hidden rounded-card bg-navy text-white shadow-card transition duration-300 hover:-translate-y-1 hover:shadow-xl']) }}>
    <div class="relative overflow-hidden">
        @if ($image)
            @if ($path)<a href="{{ $path }}" tabindex="-1" aria-hidden="true" class="block">@endif
                <x-img :src="$image" :alt="$package->title" sizes="(min-width: 1024px) 400px, (min-width: 640px) 50vw, 100vw" class="h-[260px] w-full object-cover transition-transform duration-700 group-hover/card:scale-105" />
            @if ($path)</a>@endif
        @endif
        <span class="pointer-events-none absolute inset-x-0 bottom-0 h-1/2 bg-linear-to-t from-navy/90 to-transparent"></span>
        @if ($package->duration_days)
            <p class="absolute left-4 top-4 flex items-center gap-1.5 rounded-button bg-white/95 px-3 py-1.5 font-condensed text-sm font-semibold uppercase tracking-[0.14em] text-navy shadow"><x-icon name="clock" class="size-4 text-orange-ink" />{{ $package->duration_days }} days</p>
        @endif
        @if ($package->verifiedReviewCount())
            <p class="absolute right-4 top-4 rounded-button bg-amber px-2.5 py-1.5 font-mono text-xs font-bold uppercase text-navy shadow">&#9733; {{ $package->verifiedReviewCount() }} reviews</p>
        @endif
        @if ($countries->isNotEmpty())
            <p class="absolute inset-x-4 bottom-3 flex items-center gap-1.5 font-condensed text-sm font-semibold uppercase tracking-[0.16em] text-white"><x-icon name="pin" class="size-4 shrink-0 text-orange" /><span class="truncate">{{ $countries->take(3)->join(' · ') }}@if ($countries->count() > 3) +{{ $countries->count() - 3 }}@endif</span></p>
        @endif
    </div>
    <div class="flex flex-1 flex-col p-5">
        <h3 class="font-display text-2xl font-bold leading-tight">
            @if ($path)<a href="{{ $path }}" class="hover:text-orange">{{ $package->title }}</a>@else{{ $package->title }}@endif
        </h3>
        @if ($package->verifiedBookedCount())<p class="mt-2 font-mono text-xs font-bold uppercase tracking-widest text-orange">{{ $package->verifiedBookedCount() }} booked this</p>@endif
        <p class="mt-3 line-clamp-3 text-sm leading-6 text-white/80">{{ $package->summary }}</p>

        <div class="mt-auto pt-6">
            <div class="flex items-end justify-between gap-4 rounded-lg bg-white/[0.06] px-4 py-3 ring-1 ring-white/10">
                @if ($package->price)
                    <p class="font-display text-orange"><span class="block text-xs uppercase tracking-widest text-white/60">From</span><span class="text-[32px] font-bold leading-none">${{ number_format($package->price) }}</span></p>
                    <p class="pb-0.5 text-right font-display text-sm text-white/70">
                        @if ($package->verifiedOriginalPrice())<span class="block line-through">${{ number_format($package->verifiedOriginalPrice()) }}</span>@endif
                        per person
                    </p>
                @else
                    <p class="font-display text-xl text-orange">Price on request</p>
                @endif
            </div>
            <div class="mt-4 grid grid-cols-[1fr_auto] items-center gap-4">
                <button type="button" @click="$dispatch('open-quote', {{ $quote }})" class="btn-primary uppercase tracking-widest">Get a quote</button>
                @if ($path)<a href="{{ $path }}" class="group/more inline-flex items-center gap-1.5 font-condensed font-semibold uppercase tracking-widest hover:text-orange">More info<x-icon name="arrow-right" class="size-4 transition-transform group-hover/more:translate-x-1" /><span class="sr-only"> about {{ $package->title }}</span></a>@endif
            </div>
        </div>
    </div>
</article>
