<section class="px-4 py-16 text-center md:py-24">
    <h2 class="section-title">{{ $content['trending']['title'] }}</h2>
    <p class="section-text !max-w-[780px]">{{ $content['trending']['text'] }}</p>
    <div class="relative mx-auto mt-12 max-w-[1220px] text-left md:mt-24" x-data="carousel">
        <button type="button" class="arrow left-0 min-[1340px]:-left-8" @click="move(-1)" aria-label="Previous vacations"><x-icon name="chevron-left" /></button>
        <div class="track" x-ref="track">
            @foreach ($trending as $package)
                <x-package-card :package="$package" class="slide" />
            @endforeach
        </div>
        <button type="button" class="arrow right-0 min-[1340px]:-right-8" @click="move(1)" aria-label="Next vacations"><x-icon name="chevron-right" /></button>
    </div>
</section>
