<section class="px-4 py-16 text-center md:py-20">
    <p class="eyebrow">Our Journeys in Pictures</p>
    <h2 class="section-title mt-2">Our <span class="headline-accent">Gallery</span></h2>
    <p class="section-text !max-w-[790px]">{{ $content['gallery_text'] }}</p>
    {{-- Three columns of short and tall tiles, as on the previous site. --}}
    <div x-data="swipe" class="mx-auto mt-12 max-w-[1390px]">
    <ul x-ref="track" @scroll.passive="sync()" tabindex="0" aria-label="Gallery" class="swipe grid gap-5 text-left sm:grid-cols-2 lg:grid-flow-col lg:grid-cols-3 lg:grid-rows-[repeat(22,50px)] lg:gap-y-0">
        @foreach ($gallery as $item)
            @php($tours = \App\Support\GalleryPackages::for($item->title))
            <li class="group relative h-80 overflow-hidden lg:mb-5 lg:h-auto {{ in_array($loop->index, [1, 2, 5], true) ? 'lg:row-span-12' : 'lg:row-span-10' }}"
                x-data="{ open: false }" @click.outside="open = false" @keydown.escape="open = false">
                <x-img :src="$item->image" :alt="$item->title" class="absolute inset-0 size-full object-cover" />
                <div class="absolute inset-0 bg-linear-to-t from-navy/80 to-transparent to-50%"></div>
                <p class="absolute bottom-6 left-6 font-display text-3xl font-bold text-white transition group-hover:opacity-0 group-focus-within:opacity-0" :class="open && 'opacity-0'">{{ $item->title }}</p>
                @if ($tours->isNotEmpty())
                    <button type="button" class="absolute inset-0 lg:hidden" @click="open = ! open" :aria-expanded="open" aria-label="Show tours near {{ $item->title }}"></button>
                    <div class="invisible absolute inset-0 flex flex-col justify-start overflow-y-auto lg:justify-center bg-navy/90 p-5 text-white opacity-0 transition duration-300 group-hover:visible group-hover:opacity-100 group-focus-within:visible group-focus-within:opacity-100 sm:p-7"
                         :class="open && '!visible !opacity-100'">
                        <p class="font-display text-2xl font-bold">{{ $item->title }}</p>
                        <ul class="mt-4 divide-y divide-white/15">
                            @foreach ($tours as $tour)
                                <li>
                                    <a href="{{ $tour->path() }}" class="flex items-baseline justify-between gap-3 py-2.5 hover:text-amber focus-visible:text-amber">
                                        <span class="font-semibold leading-snug">{{ $tour->title }}</span>
                                        <span class="shrink-0 text-sm text-white/80">From <span class="font-bold text-amber">${{ number_format($tour->price) }}</span> pp</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </li>
        @endforeach
    </ul>
    <x-swipe-dots />
    </div>
</section>
