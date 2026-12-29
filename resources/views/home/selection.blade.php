@php($selection = $content['selection'])
<section class="bg-[#f9f8f4] px-4 py-16 text-center md:py-24">
    <p class="eyebrow">Tour Collections</p>
    <h2 class="section-title mt-2">{!! \App\Support\Headline::html($selection['title']) !!}</h2>
    <p class="section-text !max-w-[760px]">{{ $selection['text'] }}</p>
    <div x-data="swipe" class="mx-auto mt-12 max-w-[1300px] md:mt-16">
    <ul x-ref="track" @scroll.passive="sync()" tabindex="0" aria-label="Tour collections" class="swipe grid gap-6 text-left sm:grid-cols-2 lg:grid-cols-3 lg:gap-8">
        @foreach ($selection['cards'] as $card)
            <li class="group flex flex-col overflow-hidden rounded-card bg-white shadow-card transition duration-300 hover:-translate-y-1 hover:shadow-[0_12px_32px_rgb(5_30_52/0.2)] motion-reduce:transition-none motion-reduce:hover:translate-y-0">
                <a href="{{ $card['url'] }}" tabindex="-1" aria-hidden="true" class="relative block h-[225px] overflow-hidden">
                    <x-img :src="$card['image']" class="size-full object-cover transition duration-500 group-hover:scale-105 motion-reduce:transition-none" />
                    <span class="absolute inset-0 bg-linear-to-t from-navy/60 to-transparent to-55%"></span>
                    <span class="absolute bottom-3 left-3 inline-flex items-center gap-1.5 rounded-full bg-white/95 px-3 py-1 font-display text-sm font-semibold text-navy"><x-icon name="calendar" class="size-4 text-orange" />Custom Built Itinerary</span>
                </a>
                <div class="flex flex-1 flex-col p-5 font-display text-navy md:p-6">
                    <h3 class="text-2xl font-bold leading-tight"><a href="{{ $card['url'] }}" class="hover:text-blue">{{ $card['title'] }}</a></h3>
                    <p class="mt-2 font-semibold leading-6 text-blue">{{ $card['lead'] }}</p>
                    <ul class="mt-4 space-y-2 border-t border-black/10 pt-4">
                        @foreach ($card['items'] as $line)
                            <li class="flex items-start gap-3 leading-6"><span class="mt-1 grid size-5 shrink-0 place-items-center rounded-full bg-orange/15"><x-icon name="check" class="size-3 text-orange" /></span>{{ $line }}</li>
                        @endforeach
                    </ul>
                    <div class="mt-auto pt-6">
                        <button type="button" @click="$dispatch('open-quote')" class="btn-primary w-full font-sans text-lg">Get Quote</button>
                        <div class="mt-3 flex items-center justify-between gap-3 text-sm font-sans font-semibold">
                            <button type="button" @click="$dispatch('open-quote', { kind: 'question' })" class="text-blue underline-offset-4 hover:underline">Ask us a question</button>
                            <a href="{{ $card['url'] }}" class="inline-flex items-center gap-1 text-navy hover:text-orange">View tours<span class="sr-only"> in {{ $card['title'] }}</span><x-icon name="arrow-right" class="size-4" /></a>
                        </div>
                    </div>
                </div>
            </li>
        @endforeach
    </ul>
    <x-swipe-dots />
    </div>
</section>
