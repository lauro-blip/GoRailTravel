@php
    $items = $menus->get('primary', collect());
    $current = rtrim(request()->getPathInfo(), '/').'/';
    // The home page lays a clear header over its photo; every other page has a contact bar and a white one.
    $light = ! $overlay;
    $ink = $light ? 'text-navy' : 'text-white';
    $logo = $light ? '/images/site/logo-dark.webp' : ($settings['logo'] ?? '/images/site/logo.webp');
    $phone = $settings['phone'] ?? null;
    $email = $settings['email'] ?? null;
@endphp
@if ($light)
    <div class="hidden bg-navy text-sm text-white md:block">
        <div class="mx-auto flex max-w-[1320px] items-center gap-8 px-4 py-2">
            @if ($phone)<a href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}" class="flex items-center gap-2 font-bold text-orange"><x-icon name="phone" class="size-4" />{{ $phone }}</a>@endif
            @if ($email)<a href="mailto:{{ $email }}" class="flex items-center gap-2 font-semibold hover:text-orange"><x-icon name="mail" class="size-4" />{{ $email }}</a>@endif
            <button type="button" @click="$dispatch('open-quote')" class="ml-auto rounded-full bg-orange px-5 py-1.5 font-semibold hover:bg-white hover:text-navy">Contact Tour Advisor</button>
        </div>
    </div>
@endif
<header x-data="{ solid: {{ $overlay ? 'false' : 'true' }}, open: null, mobile: false }"
        @if ($overlay) x-init="solid = window.scrollY > 40" @scroll.window.passive="solid = window.scrollY > 40" @endif
        @keydown.escape.window="open = null; mobile = false" @mouseleave="open = null"
        class="{{ $overlay ? 'fixed' : 'sticky' }} inset-x-0 top-0 z-40 transition-colors duration-300"
        @if ($overlay) :class="solid || open !== null ? 'bg-navy shadow-lg' : 'bg-transparent'" @else :class="'bg-white shadow-md'" @endif>
    <div class="mx-auto flex h-16 max-w-[1320px] items-center justify-between px-4 {{ $light ? 'xl:h-[72px]' : 'xl:h-[90px]' }}">
        <a href="/" class="shrink-0">
            <x-img :src="$logo" :alt="$settings['brand_name'] ?? 'Go Rail Travel'" eager class="h-auto w-36 xl:w-48" />
        </a>

        <nav aria-label="Main" class="hidden xl:block">
            <ul class="flex items-center gap-1 {{ $light ? '' : 'pt-4' }}">
                @foreach ($items as $i => $item)
                    @php($has = $item->kids->isNotEmpty() || ($item->layout === 'custom' && filled($item->content)) || ($item->layout === 'builder' && ! empty($item->builder['rows'])))
                    <li @pointerenter="if ($event.pointerType === 'mouse') open = {{ $has ? $i : 'null' }}">
                        <div class="flex items-center">
                            <a href="{{ $item->url ?? '#' }}"{!! $item->targetAttrs() !!} @if (! $item->url) @click.prevent="open = {{ $i }}" @endif
                               class="py-3 pl-2.5 text-[15px] font-semibold uppercase hover:text-orange {{ $has ? 'pr-1' : 'pr-2.5' }}"
                               :class="open === {{ $i }} || {{ $item->url === $current ? 'true' : 'false' }} ? 'text-orange' : '{{ $ink }}'">@if ($item->icon)<x-icon :name="$item->icon" class="mr-1 inline size-4 align-[-2px]" />@endif{{ $item->label }}@if ($item->badge_text)<span class="ml-1.5 inline-block rounded-full px-1.5 py-0.5 align-middle text-[10px] font-bold normal-case leading-none {{ $item->badgeClasses() }}">{{ $item->badge_text }}</span>@endif</a>
                            @if ($has)
                                <button type="button" class="py-3 pr-2.5 {{ $ink }}" aria-label="Show {{ $item->label }} menu"
                                        :aria-expanded="open === {{ $i }}" @click="open = $event.pointerType !== 'mouse' && open === {{ $i }} ? null : {{ $i }}">
                                    <x-icon name="chevron-down" class="size-4" />
                                </button>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        </nav>

        <button type="button" class="rounded border border-current p-2 {{ $ink }} xl:hidden" @click="mobile = true" aria-label="Open menu" :aria-expanded="mobile">
            <x-icon name="menu" class="size-6" />
        </button>
    </div>

    @foreach ($items as $i => $item)
        @if ($item->kids->isNotEmpty() || ($item->layout === 'custom' && filled($item->content)) || ($item->layout === 'builder' && ! empty($item->builder['rows'])))
            {{-- Each panel is built when it is opened, so the page does not carry every menu hidden. --}}
            <template x-if="open === {{ $i }}">
                <div class="absolute inset-x-0 top-full hidden max-h-[calc(100vh-90px)] overflow-y-auto border-t border-white/10 bg-navy text-white shadow-2xl xl:block">
                    @include('partials.menu.'.(array_key_exists((string) $item->layout, \App\Models\MenuItem::LAYOUTS) ? $item->layout : 'dropdown'), ['item' => $item])
                </div>
            </template>
        @endif
    @endforeach

    <div x-cloak x-show="mobile" x-transition.opacity class="fixed inset-0 z-50 overflow-y-auto bg-navy text-white xl:hidden" role="dialog" aria-modal="true" aria-label="Menu">
        <div class="flex h-16 items-center justify-between px-4">
            <x-img :src="$settings['logo'] ?? '/images/site/logo.webp'" :alt="$settings['brand_name'] ?? 'Go Rail Travel'" class="h-auto w-36" />
            <button type="button" @click="mobile = false" class="p-2" aria-label="Close menu"><x-icon name="close" class="size-7" /></button>
        </div>
        {{-- Built only when the menu is opened: it repeats every link and is large. --}}
        <template x-if="mobile">
            <nav aria-label="Mobile" class="px-4 pb-28">
                @include('partials.menu.mobile', ['items' => $items, 'depth' => 0])
            </nav>
        </template>
    </div>
</header>
