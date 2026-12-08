@php($panel = $item->label === 'Travel Style' ? '/images/site/menu/style-panel.webp' : null)
<div class="flex">
    <div class="relative flex w-[30%] flex-col items-center justify-center overflow-hidden p-8 text-center">
        @if ($panel)<x-img :src="$panel" class="absolute inset-0 size-full object-cover opacity-30" />@endif
        <p class="relative font-mono text-sm font-bold uppercase text-orange">{{ $item->label }}</p>
        <p class="relative mt-3 font-display text-2xl font-bold">Extraordinary Rail journeys.</p>
        <p class="relative font-display text-2xl italic text-orange">Unforgettable Rail experiences.</p>
        <p class="relative mt-4 max-w-xs text-sm">Curated Rail adventures to the world’s most breathtaking Rail destinations.</p>
    </div>
    <div class="grid flex-1 grid-cols-3">
        @foreach ($item->kids as $link)
            <a href="{{ $link->url }}" class="group border-b border-l border-white/10 p-5 hover:bg-white/5">
                @if ($link->image)<x-img :src="$link->image" class="mb-3 h-24 w-full rounded-md object-cover" />@endif
                <span class="block font-display text-lg font-semibold group-hover:text-orange">{{ $link->label }}</span>
                <span class="mt-1 block text-xs">{{ $link->description }}</span>
                <span class="mt-2 block font-mono text-sm font-bold uppercase text-orange">Discover &rarr;</span>
            </a>
        @endforeach
    </div>
</div>
