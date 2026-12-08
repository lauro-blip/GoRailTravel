<section class="px-4 py-16 text-center md:py-20">
    <h2 class="section-title">Gallery</h2>
    <p class="section-text !max-w-[790px]">{{ $content['gallery_text'] }}</p>
    {{-- Three columns of short and tall tiles, as on the previous site. --}}
    <ul class="mx-auto mt-12 grid max-w-[1390px] gap-5 text-left sm:grid-cols-2 lg:grid-flow-col lg:grid-cols-3 lg:grid-rows-[repeat(22,50px)] lg:gap-y-0">
        @foreach ($gallery as $item)
            <li class="relative h-72 lg:mb-5 lg:h-auto {{ in_array($loop->index, [1, 2, 5], true) ? 'lg:row-span-12' : 'lg:row-span-10' }}">
                <x-img :src="$item->image" :alt="$item->title" class="absolute inset-0 size-full object-cover" />
                <div class="absolute inset-0 bg-linear-to-t from-navy/80 to-transparent to-50%"></div>
                <p class="absolute bottom-6 left-6 font-display text-3xl font-bold text-white">{{ $item->title }}</p>
            </li>
        @endforeach
    </ul>
</section>
