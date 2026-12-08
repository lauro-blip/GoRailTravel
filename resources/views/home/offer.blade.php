<section class="bg-[#f5f5f5] py-14">
    <div class="mx-auto grid max-w-[1440px] overflow-hidden rounded-2xl bg-navy-soft text-white md:grid-cols-2">
        <div class="relative">
            @if ($offer->image)<x-img :src="$offer->image" class="size-full object-cover object-left" />@endif
            @if ($offer->discount_label)
                <p class="absolute right-4 top-1/2 grid size-36 -translate-y-1/2 place-content-center rounded-full bg-orange text-center font-display text-2xl font-bold leading-tight">Get<br>{{ $offer->discount_label }}<br>Off</p>
            @endif
        </div>
        <div class="p-8 md:p-12">
            <h2 class="font-condensed text-3xl font-semibold md:text-4xl">{{ $offer->title }}</h2>
            <p class="mt-5 font-display text-xl">{{ $offer->description }}</p>
            <button type="button" @click="$dispatch('open-quote')" class="btn-primary mt-8 text-xl">{{ $offer->cta_label ?: 'Get Offers Now!' }}</button>
        </div>
    </div>
</section>
