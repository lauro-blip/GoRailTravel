@php($counters = $claims->only(['tour_locations', 'train_tours', 'guides', 'support_days']))
<section class="relative isolate bg-navy px-4 py-20 text-center text-white">
    <x-img :src="$content['adventure']['image']" class="absolute inset-0 -z-10 size-full object-cover opacity-60" />
    <x-icon name="clock" class="mx-auto size-28 !stroke-1" />
    <p class="eyebrow mt-6">Start Planning</p>
    <h2 class="mt-3 font-display text-3xl font-bold leading-snug md:text-[42px]">
        @foreach ($content['adventure']['title'] as $line)<span class="block">{{ $line }}</span>@endforeach
    </h2>
    @if ($counters->isNotEmpty())
        <ul class="mx-auto mt-8 flex max-w-[850px] flex-wrap justify-center gap-5">
            @foreach ($counters as $counter)
                <li class="w-[40%] rounded-xl border-[3px] border-white py-3 md:w-48">
                    <p class="font-display text-5xl font-bold">{{ $counter->value }}</p>
                    <p class="mx-auto max-w-32 font-display text-sm uppercase">{{ $counter->label }}</p>
                </li>
            @endforeach
        </ul>
    @endif
    <button type="button" @click="$dispatch('open-quote')" class="btn-primary mt-10 !px-12 !py-4 text-xl">Get Free Quote</button>
</section>
