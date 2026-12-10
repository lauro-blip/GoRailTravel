<section class="mx-auto grid max-w-[1360px] gap-10 px-4 py-16 md:py-28 lg:grid-cols-[512px_1fr]">
    <x-img :src="$content['experiences']['image']" alt="Viaduct and loch in the Scottish Highlands" class="h-72 w-full object-cover lg:h-[555px]" />
    <div class="font-display text-navy">
        @foreach ($content['experiences']['blocks'] as $block)
            <p class="eyebrow mb-2 {{ $loop->first ? '' : 'mt-10' }}">{{ $loop->first ? 'Rail Experiences' : 'Europe by Rail' }}</p>
            <h2 class="mb-5 text-3xl font-bold md:text-[40px]">{{ $block['title'] }}</h2>
            @foreach ($block['paragraphs'] as $paragraph)<p class="leading-8">{{ $paragraph }}</p>@endforeach
        @endforeach
    </div>
</section>
