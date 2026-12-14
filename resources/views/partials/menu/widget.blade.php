@php
    $align = ($w['align'] ?? 'left') === 'center' ? 'text-center' : 'text-left';
    $just = ($w['align'] ?? 'left') === 'center' ? 'justify-center' : 'justify-start';
    $url = fn ($key = 'url') => $w[$key] ?? '';
@endphp
@switch($w['type'])
    @case('heading')
        @php
            $size = ['sm' => 'text-base', 'md' => 'text-xl', 'lg' => 'text-3xl'][$w['size']] ?? 'text-xl';
            $color = $w['color'] === 'orange' ? 'text-orange' : 'text-white';
        @endphp
        @if ($w['text'] !== '')
            <p class="font-display font-bold leading-tight {{ $size }} {{ $color }} {{ $align }}">
                @if ($url())<a href="{{ $url() }}" class="hover:text-orange-light">{{ $w['text'] }}</a>@else{{ $w['text'] }}@endif
            </p>
        @endif
        @break

    @case('text')
        <div class="menu-text text-sm leading-relaxed {{ $align }} [&_a]:text-orange [&_a]:underline [&_h2]:font-display [&_h2]:text-xl [&_h2]:font-bold [&_h3]:font-display [&_h3]:text-lg [&_h3]:font-semibold [&_ol]:list-decimal [&_ol]:pl-5 [&_p]:my-2 [&_ul]:list-disc [&_ul]:pl-5">{!! $w['html'] !!}</div>
        @break

    @case('image')
        @if ($w['src'])
            @php
                $ratio = ['16/9' => 'aspect-video', '4/3' => 'aspect-[4/3]', '1/1' => 'aspect-square', 'auto' => ''][$w['ratio']] ?? 'aspect-video';
            @endphp
            @if ($url())<a href="{{ $url() }}" class="block">@endif
                <x-img :src="$w['src']" :alt="$w['alt']" @class(['w-full object-cover', $ratio, 'rounded-lg' => $w['rounded']]) />
            @if ($url())</a>@endif
        @endif
        @break

    @case('button')
        @if ($w['label'] !== '' && $url())
            <div class="flex {{ $just }}">
                <a href="{{ $url() }}" @class(['inline-block rounded-full px-5 py-2.5 text-sm font-bold transition', 'bg-orange text-navy hover:bg-white' => $w['style'] === 'solid', 'border-2 border-orange text-orange hover:bg-orange hover:text-navy' => $w['style'] !== 'solid'])>{{ $w['label'] }}</a>
            </div>
        @endif
        @break

    @case('links')
        @php
            $links = $w['source'] === 'children'
                ? $menuItem->kids->map(fn ($k) => ['label' => $k->label, 'url' => $k->url, 'description' => $k->description])->all()
                : $w['items'];
        @endphp
        @if ($w['title'] !== '')<p class="border-b border-orange/60 pb-2 font-mono text-sm font-bold uppercase tracking-wide text-orange">{{ $w['title'] }}</p>@endif
        <ul>
            @foreach ($links as $link)
                <li class="border-b border-white/20 last:border-0">
                    <a href="{{ $link['url'] ?: '#' }}" class="group flex items-center gap-3 py-2.5">
                        <span class="min-w-0">
                            <span class="block font-display font-semibold group-hover:text-orange">{{ $link['label'] }}</span>
                            @if (! empty($link['description']))<span class="block text-xs">{{ $link['description'] }}</span>@endif
                        </span>
                        <x-icon name="chevron-right" class="ml-auto size-4 shrink-0 text-orange" />
                    </a>
                </li>
            @endforeach
        </ul>
        @if ($w['all_label'] !== '' && $w['all_url'])<a href="{{ $w['all_url'] }}" class="inline-block font-mono text-sm font-bold uppercase text-orange">{{ $w['all_label'] }} &rarr;</a>@endif
        @break

    @case('card')
        <a @if ($url()) href="{{ $url() }}" @endif class="group block overflow-hidden rounded-lg border border-white/15 hover:bg-white/5">
            @if ($w['image'])<x-img :src="$w['image']" :alt="$w['title']" class="h-32 w-full object-cover" />@endif
            <span class="block p-4">
                <span class="block font-display text-lg font-semibold group-hover:text-orange">{{ $w['title'] }}</span>
                @if ($w['text'])<span class="mt-1 block text-xs">{{ $w['text'] }}</span>@endif
                @if ($w['cta'])<span class="mt-2 block font-mono text-sm font-bold uppercase text-orange">{{ $w['cta'] }} &rarr;</span>@endif
            </span>
        </a>
        @break

    @case('promo')
        @php($h = ['sm' => 'min-h-40', 'md' => 'min-h-56', 'lg' => 'min-h-72'][$w['height']] ?? 'min-h-56')
        <div class="relative flex {{ $h }} items-end overflow-hidden rounded-lg bg-navy-soft">
            @if ($w['image'])<x-img :src="$w['image']" alt="" class="absolute inset-0 size-full object-cover" />@endif
            <span class="absolute inset-0 bg-linear-to-t from-navy/90 via-navy/40 to-transparent"></span>
            <div class="relative p-5">
                @if ($w['heading'])<p class="font-display text-2xl font-bold leading-tight">{{ $w['heading'] }}</p>@endif
                @if ($w['text'])<p class="mt-1 max-w-sm text-sm">{{ $w['text'] }}</p>@endif
                @if ($w['label'] && $url())<a href="{{ $url() }}" class="mt-3 inline-block rounded-full bg-orange px-4 py-2 text-sm font-bold text-navy hover:bg-white">{{ $w['label'] }}</a>@endif
            </div>
        </div>
        @break

    @case('tours')
        @php($tours = \App\Support\Menus::packages($w['ids']))
        @if ($tours->isNotEmpty())
            @if ($w['title'] !== '')<p class="border-b border-orange/60 pb-2 font-mono text-sm font-bold uppercase tracking-wide text-orange">{{ $w['title'] }}</p>@endif
            <div class="grid gap-3 {{ $tours->count() > 1 ? 'sm:grid-cols-2' : '' }}">
                @foreach ($tours as $tour)
                    @php($tourImage = \App\Support\Img::url($tour->gallery[0] ?? null) ?? \App\Support\Img::url($tour->social_image))
                    <a href="{{ $tour->path() }}" class="group block overflow-hidden rounded-lg border border-white/15 hover:bg-white/5">
                        @if ($tourImage)<x-img :src="$tourImage" :alt="$tour->title" class="h-24 w-full object-cover" />@endif
                        <span class="block p-3">
                            <span class="block font-display text-sm font-semibold leading-snug group-hover:text-orange">{{ $tour->title }}</span>
                            @if ($tour->duration_days)<span class="mt-1 block text-xs">{{ $tour->duration_days }} days</span>@endif
                        </span>
                    </a>
                @endforeach
            </div>
        @endif
        @break

    @case('divider')
        <hr class="border-white/25">
        @break

    @case('spacer')
        <div class="{{ ['sm' => 'h-2', 'md' => 'h-6', 'lg' => 'h-12'][$w['size']] ?? 'h-6' }}" aria-hidden="true"></div>
        @break
@endswitch
