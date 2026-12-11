@php
    // Dollar amounts in the offer wording stand out; the text itself is escaped first.
    $words = preg_replace('/\$[\d,]+(\.\d+)?/', '<strong class="font-bold text-amber">$0</strong>', e($offer->description));
@endphp
<section class="bg-[#f5f5f5] px-4 py-14 md:py-20">
    <div class="on-dark relative mx-auto grid max-w-[1300px] overflow-hidden rounded-2xl bg-gradient-to-br from-navy-soft to-navy text-white shadow-[0_20px_50px_rgb(5_30_52/0.25)] md:grid-cols-[minmax(0,5fr)_minmax(0,6fr)]">
        {{-- Track along the foot of the card --}}
        <span class="rail-strip pointer-events-none absolute inset-x-0 bottom-0 h-3 opacity-30" aria-hidden="true"></span>

        <div class="relative p-4 md:p-6 md:pr-0">
            <div class="relative h-64 overflow-hidden rounded-xl ring-1 ring-white/15 md:h-full md:min-h-[360px]">
                @if ($offer->image)<x-img :src="$offer->image" alt="" class="absolute inset-0 size-full object-cover" />@endif
                <span class="absolute inset-0 bg-gradient-to-t from-navy/60 via-transparent to-transparent"></span>
            </div>
            @if ($offer->discount_label)
                <p class="absolute bottom-0 right-8 z-10 grid size-32 -rotate-6 place-content-center rounded-full bg-orange text-center font-display text-xl font-bold leading-tight text-navy shadow-xl ring-4 ring-white md:-right-20 md:bottom-auto md:top-1/2 md:size-40 md:-translate-y-1/2 md:text-2xl">
                    <span class="text-sm font-semibold uppercase tracking-wider">Get</span>
                    <span class="text-3xl md:text-4xl">{{ $offer->discount_label }}</span>
                    <span class="text-sm font-semibold uppercase tracking-wider">Off</span>
                </p>
            @endif
        </div>

        <div class="relative flex flex-col justify-center px-7 pb-12 pt-14 md:py-14 md:pl-28 md:pr-14">
            {{-- Ticket-stub divider --}}
            <span class="absolute inset-x-7 top-0 border-t-2 border-dashed border-white/20 md:inset-x-auto md:bottom-8 md:left-0 md:top-8 md:border-l-2 md:border-t-0"></span>
            <span class="absolute -top-3 left-1/2 size-6 -translate-x-1/2 rounded-full bg-[#f5f5f5] md:-top-3 md:left-[-0.75rem] md:translate-x-0"></span>
            <span class="absolute -bottom-3 left-[-0.75rem] hidden size-6 rounded-full bg-[#f5f5f5] md:block"></span>

            <p class="eyebrow">Travel Savings</p>
            <h2 class="mt-3 font-display text-3xl font-bold leading-tight md:text-[44px]">{!! \App\Support\Headline::html($offer->title) !!}</h2>
            <p class="mt-6 max-w-xl font-display text-lg leading-8 text-white/90 md:text-xl">{!! $words !!}</p>
            <div class="mt-9 flex flex-wrap items-center gap-4">
                <button type="button" @click="$dispatch('open-quote')" class="btn-primary group gap-2 px-8 py-3.5 text-xl">{{ $offer->cta_label ?: 'Get Offers Now!' }}<x-icon name="arrow-right" class="size-5 transition-transform group-hover:translate-x-1" /></button>
                @if ($phone ?? null)
                    <a href="{{ $tel ?? '' }}" class="inline-flex items-center gap-2 rounded-button border border-white/30 px-5 py-3.5 font-semibold text-white transition-colors hover:border-orange hover:text-amber"><x-icon name="phone" class="size-5" />Or call {{ $phone }}</a>
                @endif
            </div>
        </div>
    </div>
</section>
