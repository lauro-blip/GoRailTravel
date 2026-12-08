@php($selection = $content['selection'])
<section class="px-4 py-16 text-center md:py-24">
    <h2 class="section-title">{{ $selection['title'] }}</h2>
    <p class="section-text !max-w-[760px]">{{ $selection['text'] }}</p>
    <ul class="mx-auto mt-12 grid max-w-[1300px] items-start gap-8 text-left sm:grid-cols-2 md:mt-20 lg:grid-cols-3 lg:gap-[50px]">
        @foreach ($selection['cards'] as $card)
            <li class="bg-white shadow-[0_4px_24px_rgb(0_0_0/0.18)]">
                <a href="{{ $card['url'] }}" tabindex="-1" aria-hidden="true"><x-img :src="$card['image']" class="h-[225px] w-full object-cover" /></a>
                <div class="p-5 font-display text-navy">
                    <h3 class="text-2xl font-bold"><a href="{{ $card['url'] }}" class="hover:text-blue">{{ $card['title'] }}</a></h3>
                    <p class="mt-1 flex items-center gap-2 border-b border-black/20 pb-4 text-blue"><x-icon name="calendar" class="size-5 text-navy" />Custom Built Itinerary</p>
                    <p class="mt-4 font-semibold leading-6">{{ $card['lead'] }}</p>
                    <ul class="space-y-2">
                        @foreach ($card['items'] as $line)
                            <li class="flex gap-3"><x-icon name="check" class="mt-1 size-4" />{{ $line }}</li>
                        @endforeach
                    </ul>
                    <button type="button" @click="$dispatch('open-quote')" class="btn-primary mt-4 w-full font-sans text-lg">Get Quote</button>
                    <button type="button" @click="$dispatch('open-quote', { kind: 'question' })" class="btn-outline mt-1.5 w-full font-sans text-lg">Ask Us A Question</button>
                </div>
            </li>
        @endforeach
    </ul>
</section>
