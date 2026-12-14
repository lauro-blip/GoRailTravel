@php([$regions, $popular] = [$item->kids->first(), $item->kids->get(1)])
<div class="mx-auto flex max-w-[1320px] gap-16 px-4 py-6" x-data="{ region: null, country: null }" @mouseleave="region = null; country = null">
    @if ($regions)
        <div class="w-[303px] shrink-0">
            @include('partials.menu.head', ['group' => $regions])
            <ul class="mt-2">
                @foreach ($regions->kids as $r => $region)
                    <li class="border-b border-white/30 last:border-0" @mouseenter="region = {{ $r }}; country = 0">
                        <a href="{{ $region->url }}" @focus="region = {{ $r }}; country = 0" :class="region === {{ $r }} && 'text-orange'" class="flex items-center gap-3 py-3 font-display text-lg font-semibold uppercase hover:text-orange">
                            <x-icon name="pin" class="size-5 text-amber" />{{ $region->label }}<x-icon name="chevron-right" class="ml-auto size-4 text-orange" />
                        </a>
                    </li>
                @endforeach
            </ul>
            <a href="{{ $regions->url }}" class="mt-3 inline-block font-mono text-sm font-bold uppercase text-orange">View all regions &rarr;</a>
        </div>
    @endif

    <div class="min-h-[27rem] min-w-0 flex-1">
        @if ($popular)
            <div x-show="region === null">
                @include('partials.menu.head', ['group' => $popular])
                <ul class="mt-4 grid max-w-[620px] grid-cols-4 gap-y-1">
                    @foreach ($popular->kids as $city)
                        <li><a href="{{ $city->url }}" class="flex gap-2 py-2.5 font-display hover:text-orange"><span class="text-orange" aria-hidden="true">&mdash;</span>{{ $city->label }}</a></li>
                    @endforeach
                </ul>
            </div>
        @endif
        @foreach ($regions->kids ?? [] as $r => $region)
            <div x-cloak x-show="region === {{ $r }}" class="flex gap-10">
                @if ($region->kids->isEmpty())<p class="text-sm">No countries listed yet.</p>@endif
                <div class="w-60 shrink-0">
                @include('partials.menu.head', ['group' => (object) ['icon' => 'pin', 'label' => $region->label, 'description' => 'Choose a country']])
                <ul class="mt-2">
                    @foreach ($region->kids as $c => $country)
                        <li @mouseenter="country = {{ $c }}">
                            <a href="{{ $country->url }}" @focus="country = {{ $c }}" :class="country === {{ $c }} && 'text-orange'" class="flex items-center justify-between border-b border-white/20 py-2.5 font-display text-lg hover:text-orange">
                                {{ $country->label }}<x-icon name="chevron-right" class="size-4 text-orange" />
                            </a>
                        </li>
                    @endforeach
                </ul>
                </div>
                @foreach ($region->kids as $c => $country)
                    <div x-cloak x-show="country === {{ $c }}" class="min-w-0 flex-1 border-l border-white/10 pl-10">
                        @include('partials.menu.head', ['group' => (object) ['icon' => 'pin-check', 'label' => $country->label, 'description' => $country->kids->count() ? 'Choose a city' : 'Explore this country']])
                        <ul @class(['mt-2 grid gap-x-10', 'grid-cols-2' => $country->kids->count() > 5])>
                            @foreach ($country->kids as $city)
                                <li><a href="{{ $city->url }}" class="block py-2 font-display hover:text-orange">{{ $city->label }}</a></li>
                            @endforeach
                        </ul>
                        <a href="{{ $country->url }}" class="mt-3 inline-block font-mono text-sm font-bold uppercase text-orange">View all {{ $country->label }} &rarr;</a>
                    </div>
                @endforeach
            </div>
        @endforeach
    </div>
</div>
