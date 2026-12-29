<section class="px-4 py-16 text-center md:py-24">
    <p class="eyebrow">From the Blog</p>
    <h2 class="mt-2 font-display text-[32px] font-bold text-navy-soft md:text-[56px]">Explore Our <span class="headline-accent">Articles</span></h2>
    <p class="eyebrow-sub">Ideas and guides to help you plan your rail journey.</p>
    <div x-data="swipe" class="mx-auto mt-12 max-w-[1260px] text-left">
        <div x-ref="track" @scroll.passive="sync()" tabindex="0" role="region" aria-label="Articles" class="swipe grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($posts as $post)
                <article class="flex flex-col bg-white p-2.5 shadow-card">
                    @if ($src = \App\Support\Img::url($post->image))<x-img :src="$src" :alt="$post->title" class="h-[250px] w-full object-cover" />@endif
                    <div class="flex flex-1 flex-col items-start p-5">
                        <h3 class="mt-4 text-2xl font-bold leading-tight text-navy">{{ $post->title }}</h3>
                        <p class="mb-4 mt-4 line-clamp-4 leading-5 text-navy">{{ $post->excerpt }}</p>
                        <a href="{{ $post->path() }}" class="mt-auto rounded-button bg-blue px-12 py-2.5 text-lg font-bold text-white hover:bg-navy">Read Now<span class="sr-only">: {{ $post->title }}</span></a>
                    </div>
                </article>
            @endforeach
        </div>
        <x-swipe-dots />
    </div>
</section>
