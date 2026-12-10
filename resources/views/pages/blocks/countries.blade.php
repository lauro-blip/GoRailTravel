<section class="px-4 py-14 text-navy md:py-20">
    <div class="mx-auto max-w-[1400px]">
        @include('pages.blocks.heading')

        @php($cols = match (true) { count($tiles['countries']) >= 5 => 'lg:grid-cols-5', count($tiles['countries']) === 4 => 'lg:grid-cols-4', count($tiles['countries']) === 3 => 'lg:grid-cols-3', default => 'lg:grid-cols-2' })
        <ul class="grid grid-cols-2 gap-4 md:gap-6 {{ $cols }}">
            @foreach ($tiles['countries'] as $country)
                <li class="group relative isolate aspect-[3/4] max-lg:last:odd:col-span-2 max-lg:last:odd:aspect-[8/5] overflow-hidden rounded-card bg-navy shadow-card">
                    @if ($country['image'])<x-img :src="$country['image']" alt="" class="absolute inset-0 -z-20 size-full object-cover transition duration-500 group-hover:scale-105 motion-reduce:transition-none" />@endif
                    <span class="absolute inset-0 -z-10 bg-linear-to-t from-navy/85 via-navy/20 to-transparent"></span>
                    <div class="absolute inset-x-0 bottom-0 p-4 text-white md:p-5">
                        <h3 class="font-display text-2xl font-bold leading-tight md:text-3xl"><a href="{{ $country['path'] }}" class="after:absolute after:inset-0 after:content-['']">{{ $country['name'] }}</a></h3>
                        <p class="mt-1 flex items-center justify-between gap-2 text-sm">
                            <span class="text-white/85">{{ $country['tours'] }} {{ \Illuminate\Support\Str::plural('tour', $country['tours']) }}</span>
                            <span class="inline-flex items-center gap-1 font-semibold text-amber transition group-hover:translate-x-1 motion-reduce:transition-none">Explore<x-icon name="arrow-right" class="size-4" /></span>
                        </p>
                    </div>
                </li>
            @endforeach
        </ul>

        @if ($tiles['groups'])
            <div class="mt-14 md:mt-16">
                @if ($block['html'] ?? null)<div class="prose-site text-center [&_h3]:font-display [&_h3]:text-2xl [&_h3]:font-bold">{!! \App\Support\Img::html($block['html']) !!}</div>@endif
                <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($tiles['groups'] as $name => $cities)
                        <div class="rounded-card border border-black/10 bg-white p-5 shadow-card">
                            <p class="flex items-center gap-2 font-display text-lg font-bold"><x-icon name="pin" class="size-5 text-orange" />{{ $name }}</p>
                            <ul class="mt-3 flex flex-wrap gap-2">
                                @foreach ($cities as $city)
                                    <li>
                                        @if ($city['path'])
                                            <a href="{{ $city['path'] }}" class="block rounded-full border border-black/15 px-3 py-1 text-sm transition hover:border-orange hover:text-orange">{{ $city['name'] }}</a>
                                        @else
                                            <span class="block rounded-full border border-black/10 px-3 py-1 text-sm text-navy/70">{{ $city['name'] }}</span>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        @foreach (($block['buttons'] ?? []) as $button)
            <p class="mt-10 text-center"><a href="{{ $button['url'] }}" class="btn-primary inline-block px-10">{{ $button['text'] }}</a></p>
        @endforeach
    </div>
</section>
