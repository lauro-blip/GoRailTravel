<ul @class(['border-l border-white/15 pl-4' => $depth > 0])>
    @foreach ($items as $item)
        <li x-data="{ expanded: false }" class="border-b border-white/15">
            @php($showBuilder = $item->layout === 'builder' && $item->mobile_display === 'content' && ! empty($item->builder['rows']))
            @php($showContent = $showBuilder || ($item->layout === 'custom' && $item->mobile_display === 'content' && filled($item->content)))
            <div class="flex items-center justify-between gap-3">
                @if ($item->url)
                    <a href="{{ $item->url }}"{!! $item->targetAttrs() !!} @class(['block flex-1 py-3', 'font-semibold uppercase' => $depth === 0])>{{ $item->label }}@if ($item->badge_text)<span class="ml-2 inline-block rounded-full px-1.5 py-0.5 align-middle text-[10px] font-bold normal-case leading-none {{ $item->badgeClasses() }}">{{ $item->badge_text }}</span>@endif</a>
                @else
                    <button type="button" @click="expanded = ! expanded" @class(['block flex-1 py-3 text-left', 'font-semibold uppercase' => $depth === 0])>{{ $item->label }}</button>
                @endif
                @if ($item->kids->isNotEmpty() || $showContent)
                    <button type="button" class="p-3" @click="expanded = ! expanded" :aria-expanded="expanded" aria-label="Show {{ $item->label }} links">
                        <x-icon name="chevron-down" class="size-5 transition-transform" ::class="expanded && 'rotate-180'" />
                    </button>
                @endif
            </div>
            @if ($showBuilder)
                <div x-cloak x-show="expanded" class="pb-3">@include('partials.menu.builder', ['item' => $item, 'mobile' => true])</div>
            @elseif ($showContent)
                <div x-cloak x-show="expanded" class="menu-custom pb-3 [&_a]:text-orange [&_a]:underline [&_h2]:font-display [&_h2]:text-xl [&_h2]:font-bold [&_h3]:font-semibold [&_ol]:list-decimal [&_ol]:pl-6 [&_p]:my-2 [&_ul]:list-disc [&_ul]:pl-6 [&_img]:max-w-full [&_img]:rounded">{!! $item->content !!}</div>
            @elseif ($item->kids->isNotEmpty())
                <div x-cloak x-show="expanded">
                    @include('partials.menu.mobile', ['items' => $item->kids, 'depth' => $depth + 1])
                </div>
            @endif
        </li>
    @endforeach
</ul>
