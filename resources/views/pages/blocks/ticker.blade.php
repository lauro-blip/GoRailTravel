{{-- The strip of names that scrolled under the hero. --}}
<div class="marquee relative z-10 -mt-[60px] h-[60px] overflow-hidden bg-navy/60 py-5 text-sm font-semibold text-white" role="region" aria-label="Highlights">
    <div class="marquee-track flex w-max">
        @foreach ([false, true] as $copy)
            <ul class="flex shrink-0 items-center" @if ($copy) aria-hidden="true" @endif>
                @foreach (range(1, max(1, (int) ceil(12 / count($items)))) as $repeat)
                    @foreach ($items as $item)<li class="flex items-center gap-2 whitespace-nowrap px-8"><x-icon name="pin" class="size-4 text-orange" />{{ $item }}</li>@endforeach
                @endforeach
            </ul>
        @endforeach
    </div>
</div>
