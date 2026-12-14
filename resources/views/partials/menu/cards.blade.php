@php($panel = $item->panel_image)
<div class="flex">
    <div class="relative flex w-[30%] flex-col items-center justify-center overflow-hidden p-8 text-center">
        @if ($panel)<x-img :src="$panel" class="absolute inset-0 size-full object-cover opacity-30" />@endif
        <p class="relative font-mono text-sm font-bold uppercase text-orange">{{ $item->label }}</p>
        @if ($item->panel_heading)<p class="relative mt-3 font-display text-2xl font-bold">{{ $item->panel_heading }}</p>@endif
        @if ($item->panel_accent)<p class="relative font-display text-2xl italic text-orange">{{ $item->panel_accent }}</p>@endif
        @if ($item->panel_text)<p class="relative mt-4 max-w-xs text-sm">{{ $item->panel_text }}</p>@endif
    </div>
    <div class="grid flex-1 grid-cols-3">
        @foreach ($item->kids as $link)
            <a href="{{ $link->url }}"{!! $link->targetAttrs() !!} class="group border-b border-l border-white/10 p-5 hover:bg-white/5">
                @if ($link->image)<x-img :src="$link->image" class="mb-3 h-24 w-full rounded-md object-cover" />@endif
                <span class="block font-display text-lg font-semibold group-hover:text-orange">{{ $link->label }}</span>
                <span class="mt-1 block text-xs">{{ $link->description }}</span>
                <span class="mt-2 block font-mono text-sm font-bold uppercase text-orange">Discover &rarr;</span>
            </a>
        @endforeach
    </div>
</div>
