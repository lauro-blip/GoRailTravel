<section class="px-4 py-16 text-center md:py-24">
    <h2 class="section-title">{{ $content['destinations']['title'] }}</h2>
    <p class="section-text">{{ $content['destinations']['text'] }}</p>

    <div class="relative mx-auto mt-12 max-w-[1260px] text-left md:mt-24" x-data="carousel">
        <button type="button" class="arrow left-0 min-[1340px]:-left-8" @click="move(-1)" aria-label="Previous destinations"><x-icon name="chevron-left" /></button>
        <ul class="track pb-5" x-ref="track">
            @foreach ($countries as $country)
                @php($url = $country->urlPaths->firstWhere('path', "/regions/western-europe/{$country->slug}/")?->path ?? $country->path())
                <li class="slide flex flex-col bg-white shadow-card">
                    <div class="relative">
                        @if ($country->hero_image)<x-img :src="$country->hero_image" :alt="$country->name" class="h-[260px] w-full object-cover lg:h-[350px]" />@endif
                        <div class="absolute inset-x-0 bottom-0 bg-linear-to-t from-navy/80 to-transparent p-5 pt-16">
                            <h3 class="font-display text-3xl font-bold uppercase text-white md:text-4xl">{{ $country->name }}</h3>
                        </div>
                    </div>
                    <div class="flex flex-1 flex-col p-2.5 pb-5">
                        <p class="mt-3 text-2xl font-medium text-navy-soft">{{ $country->tagline }}</p>
                        <ul class="mb-6 mt-4 flex flex-wrap gap-x-4 gap-y-4 px-1 font-display text-muted">
                            @foreach ($country->popular_cities ?? [] as $city)
                                <li class="flex items-center gap-1.5"><x-icon name="pin" class="size-4" />{{ $city }}</li>
                            @endforeach
                        </ul>
                        @if ($url)<a href="{{ $url }}" class="btn-primary mt-auto w-full text-xl">View {{ $country->name }}</a>@endif
                    </div>
                </li>
            @endforeach
        </ul>
        <button type="button" class="arrow right-0 min-[1340px]:-right-8" @click="move(1)" aria-label="Next destinations"><x-icon name="chevron-right" /></button>
    </div>
    <a href="/all-destinations/" class="btn-primary mt-8">View All Destinations</a>
</section>
