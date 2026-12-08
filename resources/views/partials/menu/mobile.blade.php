<ul @class(['border-l border-white/15 pl-4' => $depth > 0])>
    @foreach ($items as $item)
        <li x-data="{ expanded: false }" class="border-b border-white/15">
            <div class="flex items-center justify-between gap-3">
                @if ($item->url)
                    <a href="{{ $item->url }}" @class(['block flex-1 py-3', 'font-semibold uppercase' => $depth === 0])>{{ $item->label }}</a>
                @else
                    <button type="button" @click="expanded = ! expanded" @class(['block flex-1 py-3 text-left', 'font-semibold uppercase' => $depth === 0])>{{ $item->label }}</button>
                @endif
                @if ($item->kids->isNotEmpty())
                    <button type="button" class="p-3" @click="expanded = ! expanded" :aria-expanded="expanded" aria-label="Show {{ $item->label }} links">
                        <x-icon name="chevron-down" class="size-5 transition-transform" ::class="expanded && 'rotate-180'" />
                    </button>
                @endif
            </div>
            @if ($item->kids->isNotEmpty())
                <div x-cloak x-show="expanded">
                    @include('partials.menu.mobile', ['items' => $item->kids, 'depth' => $depth + 1])
                </div>
            @endif
        </li>
    @endforeach
</ul>
