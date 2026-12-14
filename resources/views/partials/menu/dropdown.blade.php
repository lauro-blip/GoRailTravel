<div class="mx-auto max-w-[1320px] px-4 py-6">
    <ul class="grid grid-cols-3 gap-x-10">
        @foreach ($item->kids as $link)
            <li class="border-b border-white/20">
                <a href="{{ $link->url }}"{!! $link->targetAttrs() !!} class="group flex items-center gap-3 py-3">
                    <span class="min-w-0">
                        <span class="block font-display font-semibold group-hover:text-orange">{{ $link->label }}</span>
                        @if ($link->description)<span class="block text-xs">{{ $link->description }}</span>@endif
                    </span>
                    <x-icon name="chevron-right" class="ml-auto size-4 shrink-0 text-orange" />
                </a>
                @foreach ($link->kids as $sub)
                    <a href="{{ $sub->url }}"{!! $sub->targetAttrs() !!} class="block py-1.5 pl-4 text-sm hover:text-orange">{{ $sub->label }}</a>
                @endforeach
            </li>
        @endforeach
    </ul>
</div>
