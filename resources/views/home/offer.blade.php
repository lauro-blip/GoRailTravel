@php
    // Dollar amounts in the offer wording stand out; the text itself is escaped first.
    $words = preg_replace('/\$[\d,]+(\.\d+)?/', '<strong class="font-bold text-amber">$0</strong>', e($offer->description));
@endphp
<section class="bg-[#f5f5f5] px-4 py-14 md:py-20">
    <div class="mx-auto grid max-w-[1300px] overflow-hidden rounded-2xl bg-gradient-to-br from-navy-soft to-navy text-white shadow-[0_20px_50px_rgb(5_30_52/0.25)] md:min-h-[380px] md:grid-cols-[1.05fr_1fr]">
        <div class="relative min-h-[260px] md:min-h-full">
            @if ($offer->image)<x-img :src="$offer->image" alt="" class="absolute inset-0 size-full object-cover object-left md:[clip-path:ellipse(98%_100%_at_0%_50%)]" />@endif
            <span class="absolute inset-0 bg-gradient-to-t from-navy/50 to-transparent md:bg-gradient-to-r md:from-transparent md:to-navy/30"></span>
            @if ($offer->discount_label)
                <p class="absolute -bottom-0 right-5 grid size-32 -rotate-6 place-content-center rounded-full bg-orange text-center font-display text-xl font-bold leading-tight text-navy shadow-xl ring-4 ring-white max-md:bottom-5 md:right-2 md:top-1/2 md:size-40 md:-translate-y-1/2 md:text-2xl">
                    <span class="text-sm font-semibold uppercase tracking-wider">Get</span>
                    <span class="text-3xl md:text-4xl">{{ $offer->discount_label }}</span>
                    <span class="text-sm font-semibold uppercase tracking-wider">Off</span>
                </p>
            @endif
        </div>
        <div class="flex flex-col justify-center p-7 md:p-12 md:pl-16">
            <p class="eyebrow">Travel Savings</p>
            <h2 class="mt-3 font-display text-3xl font-bold leading-tight md:text-[40px]">{!! \App\Support\Headline::html($offer->title) !!}</h2>
            <p class="mt-6 max-w-xl font-display text-lg leading-8 text-white/90 md:text-xl">{!! $words !!}</p>
            <div class="mt-8 flex flex-wrap items-center gap-x-6 gap-y-4">
                <button type="button" @click="$dispatch('open-quote')" class="btn-primary text-xl">{{ $offer->cta_label ?: 'Get Offers Now!' }}</button>
                @if ($phone ?? null)
                    <a href="{{ $tel ?? '' }}" class="inline-flex items-center gap-2 font-semibold text-white hover:text-amber"><x-icon name="phone" class="size-5" />Or call {{ $phone }}</a>
                @endif
            </div>
        </div>
    </div>
</section>
