<section class="px-4 py-16 text-center md:py-24">
    <p class="eyebrow">Where to Go</p>
    <h2 class="section-title mt-2">{!! \App\Support\Headline::html($content['destinations']['title']) !!}</h2>
    <p class="section-text">{{ $content['destinations']['text'] }}</p>

    <div class="relative mx-auto mt-12 max-w-[1260px] text-left md:mt-24" x-data="carousel">
        <button type="button" class="arrow left-0 min-[1340px]:-left-8" @click="move(-1)" aria-label="Previous destinations"><x-icon name="chevron-left" /></button>
        <ul class="track pb-5" x-ref="track">
            @foreach ($countries as $country)
                @php($url = $country->urlPaths->firstWhere('path', "/regions/western-europe/{$country->slug}/")?->path ?? $country->path())
                <li class="slide group/card flex flex-col bg-white shadow-card transition-shadow duration-300 hover:shadow-xl">
                    <div class="relative overflow-hidden">
                        @if ($country->hero_image)<x-img :src="$country->hero_image" :alt="$country->name" class="h-[260px] w-full object-cover transition-transform duration-700 group-hover/card:scale-105 lg:h-[350px]" />@endif
                        <span class="absolute inset-x-0 bottom-0 h-2/3 bg-linear-to-t from-navy/85 to-transparent"></span>
                        @if ($region = $country->regions->first())
                            <p class="absolute left-4 top-4 rounded-button bg-white/95 px-3 py-1 font-condensed text-xs font-semibold uppercase tracking-[0.18em] text-navy shadow">{{ $region->name }}</p>
                        @endif
                        <h3 class="absolute inset-x-5 bottom-4 font-display text-3xl font-bold uppercase text-white md:text-4xl">{{ $country->name }}</h3>
                    </div>
                    <div class="relative flex flex-1 flex-col px-5 pb-5 pt-6">
                        <span class="absolute -top-2.5 -left-2.5 size-5 rounded-full bg-white"></span>
                        <span class="absolute -right-2.5 -top-2.5 size-5 rounded-full bg-white"></span>
                        <span class="absolute inset-x-5 top-0 border-t-2 border-dashed border-navy/15"></span>
                        <p class="text-2xl font-medium leading-snug text-navy-soft">{{ $country->tagline }}</p>
                        @if ($country->popular_cities)
                            <p class="mt-4 font-condensed text-xs font-semibold uppercase tracking-[0.18em] text-muted">Popular stops</p>
                            <ul class="mb-6 mt-2 flex flex-wrap gap-2 font-display text-sm text-navy">
                                @foreach ($country->popular_cities as $city)
                                    <li class="flex items-center gap-1.5 rounded-full bg-[#f9f8f4] px-3 py-1.5 ring-1 ring-navy/10"><x-icon name="pin" class="size-4 text-orange-ink" />{{ $city }}</li>
                                @endforeach
                            </ul>
                        @endif
                        @if ($url)<a href="{{ $url }}" class="btn-primary group/btn mt-auto w-full gap-2 text-xl">View {{ $country->name }}<x-icon name="arrow-right" class="size-5 transition-transform group-hover/btn:translate-x-1" /></a>@endif
                    </div>
                </li>
            @endforeach
        </ul>
        <button type="button" class="arrow right-0 min-[1340px]:-right-8" @click="move(1)" aria-label="Next destinations"><x-icon name="chevron-right" /></button>
    </div>
    <a href="/all-destinations/" class="btn-outline mt-10 gap-2 px-8 text-lg">See all destinations<x-icon name="arrow-right" class="size-5" /></a>
</section>
