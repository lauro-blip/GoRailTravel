@php($why = $content['why'])
<section class="relative isolate bg-navy px-4 py-20 text-white md:py-28">
    <x-img :src="$why['image']" class="absolute inset-0 -z-10 size-full object-cover opacity-25" />
    <p class="eyebrow text-center">&#9670;&ensp;{{ $why['eyebrow'] }}&ensp;&#9670;</p>
    <h2 class="mt-3 text-center font-display text-[32px] font-bold md:text-[60px]">{{ $why['title'] }}</h2>
    <ul class="mx-auto mt-12 grid max-w-[1380px] gap-5 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($why['items'] as $item)
            <li class="border border-white/20 bg-navy/30 p-7">
                <x-icon :name="$item['icon']" class="size-9 text-orange" />
                <h3 class="mt-4 font-display text-2xl font-bold">{{ $item['title'] }}</h3>
                <p class="mt-4 font-display font-medium leading-6">{{ $item['text'] }}</p>
            </li>
        @endforeach
    </ul>
</section>
