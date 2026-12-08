<section class="bg-[#f5faff] px-4 py-20 text-center">
    <h2 class="section-title">Our Partners</h2>
    <div class="relative mx-auto mt-10 max-w-[1360px]" x-data="carousel">
        <button type="button" class="arrow left-0 !bg-transparent !text-blue" @click="move(-1)" aria-label="Previous partners"><x-icon name="chevron-left" /></button>
        <ul class="track items-center md:mx-10" x-ref="track">
            @foreach ($partners as $partner)
                <li class="grid w-1/2 shrink-0 snap-start place-items-center sm:w-1/3 lg:w-[calc((100%-4rem)/5)]">
                    <x-img :src="$partner->image" :alt="$partner->title" class="h-20 w-full max-w-[200px] object-contain" />
                </li>
            @endforeach
        </ul>
        <button type="button" class="arrow right-0 !bg-transparent !text-blue" @click="move(1)" aria-label="Next partners"><x-icon name="chevron-right" /></button>
    </div>
</section>
