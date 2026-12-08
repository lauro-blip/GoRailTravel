@php
    $items = $menus->get('primary', collect());
    $current = rtrim(request()->getPathInfo(), '/').'/';
@endphp
<header x-data="{ solid: {{ $overlay ? 'false' : 'true' }}, open: null, mobile: false }"
        @if ($overlay) x-init="solid = window.scrollY > 40" @scroll.window.passive="solid = window.scrollY > 40" @endif
        @keydown.escape.window="open = null; mobile = false" @mouseleave="open = null"
        class="{{ $overlay ? 'fixed' : 'sticky' }} inset-x-0 top-0 z-40 transition-colors duration-300"
        :class="solid || open !== null ? 'bg-navy shadow-lg' : '{{ $overlay ? 'bg-transparent' : 'bg-navy' }}'">
    <div class="mx-auto flex h-16 max-w-[1320px] items-center justify-between px-4 xl:h-[90px]">
        <a href="/" class="shrink-0">
            <x-img :src="$settings['logo'] ?? '/images/site/logo.webp'" :alt="$settings['brand_name'] ?? 'Go Rail Travel'" eager class="h-auto w-36 xl:w-48" />
        </a>

        <nav aria-label="Main" class="hidden xl:block">
            <ul class="flex items-center gap-1 pt-4">
                @foreach ($items as $i => $item)
                    @php($has = $item->kids->isNotEmpty())
                    <li @pointerenter="if ($event.pointerType === 'mouse') open = {{ $has ? $i : 'null' }}">
                        <div class="flex items-center">
                            <a href="{{ $item->url ?? '#' }}" @if (! $item->url) @click.prevent="open = {{ $i }}" @endif
                               class="py-3 pl-2.5 text-[15px] font-semibold uppercase hover:text-orange {{ $has ? 'pr-1' : 'pr-2.5' }}"
                               :class="open === {{ $i }} || {{ $item->url === $current ? 'true' : 'false' }} ? 'text-orange' : 'text-white'">{{ $item->label }}</a>
                            @if ($has)
                                <button type="button" class="py-3 pr-2.5 text-white" aria-label="Show {{ $item->label }} menu"
                                        :aria-expanded="open === {{ $i }}" @click="open = $event.pointerType !== 'mouse' && open === {{ $i }} ? null : {{ $i }}">
                                    <x-icon name="chevron-down" class="size-4" />
                                </button>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        </nav>

        <button type="button" class="rounded border border-white/60 p-2 text-white xl:hidden" @click="mobile = true" aria-label="Open menu" :aria-expanded="mobile">
            <x-icon name="menu" class="size-6" />
        </button>
    </div>

    @foreach ($items as $i => $item)
        @if ($item->kids->isNotEmpty())
            <div x-cloak x-show="open === {{ $i }}" x-transition.opacity.duration.150ms
                 class="absolute inset-x-0 top-full hidden max-h-[calc(100vh-90px)] overflow-y-auto border-t border-white/10 bg-navy text-white shadow-2xl xl:block">
                @include('partials.menu.'.match ($item->icon) { 'destinations' => 'destinations', 'columns' => 'columns', default => 'cards' }, ['item' => $item])
            </div>
        @endif
    @endforeach

    <div x-cloak x-show="mobile" x-transition.opacity class="fixed inset-0 z-50 overflow-y-auto bg-navy text-white xl:hidden" role="dialog" aria-modal="true" aria-label="Menu">
        <div class="flex h-16 items-center justify-between px-4">
            <x-img :src="$settings['logo'] ?? '/images/site/logo.webp'" :alt="$settings['brand_name'] ?? 'Go Rail Travel'" class="h-auto w-36" />
            <button type="button" @click="mobile = false" class="p-2" aria-label="Close menu"><x-icon name="close" class="size-7" /></button>
        </div>
        <nav aria-label="Mobile" class="px-4 pb-28">
            @include('partials.menu.mobile', ['items' => $items, 'depth' => 0])
        </nav>
    </div>
</header>
