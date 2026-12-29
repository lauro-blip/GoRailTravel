@props(['image' => null, 'eyebrow' => null, 'title' => null, 'intro' => null, 'items' => []])
{{-- Shared "why us" layout: photo behind navy, centred heading and intro, bordered icon cards. --}}
<section {{ $attributes->class(['relative isolate bg-navy px-4 py-20 text-white md:py-28']) }}>
    @if ($image)<x-img :src="$image" class="absolute inset-0 -z-10 size-full object-cover opacity-25" />@endif
    @if ($eyebrow)<div class="text-center"><p class="eyebrow">{{ $eyebrow }}</p></div>@endif
    @if ($title)<h2 class="mt-3 text-center font-display text-[32px] font-bold md:text-[60px]">{!! \App\Support\Headline::html($title) !!}</h2>@endif
    @if ($intro)<p class="eyebrow-sub">{{ $intro }}</p>@endif
    <div x-data="swipe" class="mx-auto mt-12 max-w-[1380px]">
    <ul x-ref="track" @scroll.passive="sync()" tabindex="0" aria-label="{{ $title ? strip_tags($title) : 'Why choose us' }}" class="swipe grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($items as $item)
            <li class="border border-white/20 bg-navy/70 p-7">
                <x-icon :name="$item['icon']" class="size-9 text-orange" />
                <h3 class="mt-4 font-display text-2xl font-bold">{{ $item['title'] }}</h3>
                <p class="mt-4 font-display font-medium leading-6">{{ $item['text'] }}</p>
            </li>
        @endforeach
    </ul>
    <x-swipe-dots dark />
    </div>
</section>
