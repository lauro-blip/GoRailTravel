<section class="px-4 py-16 text-center md:py-24">
    <h2 class="font-display text-[32px] font-bold text-navy-soft md:text-[56px]">Explore Our Articles</h2>
    <div class="relative mx-auto mt-12 max-w-[1260px] text-left" x-data="carousel">
        <button type="button" class="arrow left-0 min-[1340px]:-left-8" @click="move(-1)" aria-label="Previous articles"><x-icon name="chevron-left" /></button>
        <div class="track p-2.5" x-ref="track">
            @foreach ($posts as $post)
                <article class="slide flex flex-col bg-white p-2.5 shadow-card">
                    @if ($post->image && str_starts_with($post->image, '/'))<x-img :src="$post->image" :alt="$post->title" class="h-[250px] w-full object-cover" />@endif
                    <div class="flex flex-1 flex-col items-start p-5">
                        <h3 class="mt-4 text-2xl font-bold leading-tight text-navy">{{ $post->title }}</h3>
                        <p class="mb-4 mt-4 line-clamp-4 leading-5 text-navy">{{ $post->excerpt }}</p>
                        <a href="{{ $post->path() }}" class="mt-auto rounded-button bg-blue px-12 py-2.5 text-lg font-bold text-white hover:bg-navy">Read Now<span class="sr-only">: {{ $post->title }}</span></a>
                    </div>
                </article>
            @endforeach
        </div>
        <button type="button" class="arrow right-0 min-[1340px]:-right-8" @click="move(1)" aria-label="Next articles"><x-icon name="chevron-right" /></button>
    </div>
</section>
