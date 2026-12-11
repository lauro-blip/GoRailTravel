@props(['package'])
<article {{ $attributes->merge(['class' => 'flex flex-col overflow-hidden rounded-card bg-navy text-white']) }}>
    <div class="relative">
        @php($image = \App\Support\Img::url($package->gallery[0] ?? null) ?? \App\Support\Img::url($package->social_image))
        @if ($image)<x-img :src="$image" :alt="$package->title" class="h-[275px] w-full object-cover" />@endif
        @if ($package->verifiedReviewCount())
            <p class="absolute right-0 top-5 bg-amber text-navy px-2.5 py-1.5 font-mono text-xs font-bold uppercase">&#9733; {{ $package->verifiedReviewCount() }} reviews</p>
        @endif
    </div>
    <div class="flex flex-1 flex-col p-5">
        <p class="flex gap-5 font-mono text-xs font-bold uppercase tracking-widest text-orange">
            @if ($package->duration_days)<span>{{ $package->duration_days }} day tour</span>@endif
            @if ($package->verifiedBookedCount())<span>{{ $package->verifiedBookedCount() }} booked this</span>@endif
        </p>
        <h3 class="mt-3 font-display text-2xl font-bold leading-tight">{{ $package->title }}</h3>
        <p class="mb-5 mt-4 line-clamp-2 text-sm leading-6 text-white/80">{{ $package->summary }}</p>
        <div class="mt-auto flex items-end gap-8 border-t border-white/30 pt-8">
            @if ($package->verifiedOriginalPrice())
                <p class="font-display text-white/70 line-through"><span class="block text-xs uppercase">From</span>${{ number_format($package->verifiedOriginalPrice()) }}<small>pp</small></p>
            @endif
            @if ($package->price)
                <p class="font-display text-orange"><span class="block text-xs uppercase text-white/60">From</span><span class="text-[28px] font-bold">${{ number_format($package->price) }}</span><small>pp</small></p>
            @else
                <p class="font-display text-xl text-orange">Price on request</p>
            @endif
        </div>
        <div class="mt-8 flex items-center justify-between gap-3 px-2 pb-3 font-condensed font-semibold uppercase tracking-widest">
            <button type="button" @click="$dispatch('open-quote', { package: {{ $package->id }}, title: @js($package->title), nights: {{ (int) ($package->nights ?: max(0, (int) $package->duration_days - 1)) }}, country: @js($package->relationLoaded('countries') && $package->countries->count() === 1 ? $package->countries->first()->name : null) })" class="btn-primary uppercase tracking-widest">Get a quote</button>
            @if ($package->path())<a href="{{ $package->path() }}" class="underline hover:text-orange">More info<span class="sr-only"> about {{ $package->title }}</span></a>@endif
        </div>
    </div>
</article>
