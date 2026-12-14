@php
    $cards = $block['cards'] ?? [];
    $eyebrow = $block['eyebrow'] ?? \App\Support\Eyebrow::for($block['title'] ?? null, $fallback ?? null);
    $faqs = $block['faqs'] ?? [];
    $bullets = $block['bullets'] ?? [];
    $html = \App\Support\Img::html($block['html'] ?? '');
    // Small icons are not stretched into photo tiles.
    $photo = function (array $card) {
        $url = \App\Support\Img::url($card['image'] ?? null);
        $size = $url && is_file(public_path(ltrim($url, '/'))) ? getimagesize(public_path(ltrim($url, '/'))) : null;

        return $url && (! $size || $size[0] >= 300);
    };
    $tiles = $cards && count(array_filter($cards, $photo)) >= count($cards) / 2;
    $stops = $block['stops'] ?? [];
    $table = $block['table'] ?? null;
    // Up to two pictures sit beside the text.
    $pictures = collect($block['images'] ?? [])->pluck('src')->push($block['bg'] ?? null)
        ->map(fn ($src) => \App\Support\Img::url($src))->filter()->unique()->take(2)->values();
    $split = ! $cards && ! $faqs && ! $stops && ! $table && $pictures->isNotEmpty() && ($html || $bullets);
    // The previous section's colour decides the background; photo-backed card sections stay dark.
    $shade = $block['color'] ?? null;
    $shaded = $shade && array_sum(array_map('hexdec', str_split(substr($shade, 1), 2))) < 330;
    $dark = ($cards && ! $tiles && ($block['bg'] ?? null)) || $stops || $shaded;
    // Short, linked, photo-backed cards (the regions grid) get the larger "region" treatment.
    $regionTiles = $tiles && ! ($block['carousel'] ?? false) && count($cards) >= 3 && collect($cards)->every(fn ($c) => filled($c['text'] ?? null) && mb_strlen($c['text']) <= 80 && filled($c['button'] ?? null)
        && str_starts_with((string) ($c['url'] ?? ''), '/') && ! ctype_digit((string) ($c['label'] ?? '')) && \App\Support\Img::url($c['image'] ?? null));
    $ticket = collect($cards)->contains(fn ($c) => filled($c['label'] ?? null)) && ! $tiles;
    $banner = ! $cards && ! $faqs && ! $bullets && ! $html && ! $stops && ! $table && ! ($block['images'] ?? [])
        && ($block['title'] ?? null) ? \App\Support\Img::url($block['bg'] ?? null) : null;
    // Untitled rows of full profiles or destinations: photo above, words below.
    $stacked = $tiles && ! ($block['title'] ?? null) && collect($cards)->every(fn ($c) => ($c['text'] ?? null) && ! ($c['label'] ?? null));
    // Cards without a photo get an icon that suits their heading.
    $icon = function (string $title): string {
        foreach (['train|rail|track|route' => 'train', 'seat|class|first' => 'diamond', 'dining|cuisine|meal|dessert|wine|taste' => 'heart',
            'guide|expert|specialist|support|service' => 'user-check', 'group|family|solo|everyone' => 'users', 'accommodation|stay|hotel' => 'briefcase',
            'plan|itinerar|custom|tailor|bespoke|package' => 'clipboard', 'safe|certif' => 'certificate', 'deal|value|price' => 'percent',
            'km|distance|journey' => 'route', 'hour|time|day|flexib' => 'clock', 'local|point|destination' => 'pin-check'] as $words => $name) {
            if (preg_match("/{$words}/i", $title)) {
                return $name;
            }
        }

        return 'compass';
    };
    // Headings with nothing under them (their widgets are generated from the database) are left out.
    $empty = ! $cards && ! $faqs && ! $bullets && ! $html && ! $stops && ! $table && ! $banner && ! ($block['images'] ?? []);
@endphp
@if (($block['widget'] ?? null) === 'guides')
    @include('pages.guides', ['text' => $block['html'] ?? null])
@elseif (($block['widget'] ?? null) === 'articles')
    @include('pages.blocks.articles', ['title' => $block['title'] ?? null])
@elseif (($block['widget'] ?? null) === 'testimonials')
    @include('pages.blocks.testimonials')
@elseif (($block['widget'] ?? null) === 'offer')
    @includeWhen($pageOffer = \App\Models\Offer::visible()->latest()->first(), 'home.offer', ['offer' => $pageOffer])
@elseif (($block['carousel'] ?? false) && $bullets && ($tiles_countries = \App\Support\CountryTiles::build($cards, $bullets)))
    @include('pages.blocks.countries', ['tiles' => $tiles_countries])
@elseif ($banner)
<section class="relative isolate flex min-h-[320px] items-end overflow-hidden bg-navy px-4 py-10 text-white md:min-h-[420px]">
    <x-img :src="$banner" alt="" class="absolute inset-0 -z-20 size-full object-cover" />
    <div class="absolute inset-0 -z-10 bg-gradient-to-t from-navy to-transparent"></div>
    <div class="mx-auto w-full max-w-[1300px]">
        @if ($eyebrow)<p class="eyebrow mb-2">{{ $eyebrow }}</p>@endif
        <h2 class="font-display text-3xl font-bold leading-tight md:text-[44px]">{{ $block['title'] }}</h2>
    </div>
</section>
@elseif ($cards && ! $tiles && ($block['eyebrow'] ?? null) === 'The Go Rail Difference' && ($featureBg = \App\Support\Img::url($block['bg'] ?? null)))
    <x-feature-grid :image="$featureBg" :eyebrow="$block['eyebrow']" :title="$block['title'] ?? null" :intro="$block['subtitle'] ?? 'What to expect when you plan your rail journey with us.'"
        :items="collect($cards)->map(fn ($c) => ['icon' => $icon($c['title']), 'title' => $c['title'], 'text' => $c['text'] ?? ''])->all()" />
@elseif (! $empty)
<section class="px-4 py-14 md:py-20 {{ $dark ? 'on-dark bg-navy text-white' : 'text-navy' }}" @if ($shade && (! $dark || $shaded) && preg_match('/^#[0-9A-F]{6}$/', $shade)) style="background-color: {{ $shade }}" @endif>
    <div class="mx-auto max-w-[1400px]">
        @if ($split)
            <div class="grid items-center gap-8 md:grid-cols-2 md:gap-14">
                <div class="grid gap-3 {{ $pictures->count() > 1 ? 'grid-cols-2' : '' }} {{ $index % 2 ? 'md:order-2' : '' }}">
                    @foreach ($pictures as $picture)
                        <x-img :src="$picture" :alt="$block['title'] ?? ''" class="w-full rounded-card object-cover {{ $pictures->count() > 1 ? 'aspect-[2/3]' : 'aspect-[4/3]' }}" />
                    @endforeach
                </div>
                <div>
                    @if ($eyebrow)<p class="eyebrow mb-2">{{ $eyebrow }}</p>@endif
                    @if ($block['title'] ?? null)<h2 class="block-title">{!! \App\Support\Headline::html($block['title']) !!}</h2>@endif
                    @if ($block['subtitle'] ?? null)<p class="mt-3 font-display text-lg">{{ $block['subtitle'] }}</p>@endif
                    <div class="prose-site mt-4 {{ $dark ? 'text-white' : 'text-ink' }}">{!! $html !!}</div>
                    @if ($bullets)
                        <ul class="space-y-2">@foreach ($bullets as $item)<li class="flex items-start gap-2"><x-icon name="check" class="mt-1 size-4 text-orange" />{{ $item }}</li>@endforeach</ul>
                    @endif
                    <button type="button" @click="$dispatch('open-quote')" class="btn-primary mt-6">{{ $block['buttons'][0]['text'] ?? 'Plan My Journey' }}</button>
                </div>
            </div>
        @else
            @include('pages.blocks.heading')
            @if ($stops)
                <div class="overflow-x-auto pb-4" tabindex="0" role="region" aria-label="Stations along the route">
                    <ol class="flex min-w-max justify-center md:min-w-0">
                        @foreach ($stops as $stop)
                            <li class="relative min-w-[110px] flex-1 text-center before:absolute before:inset-x-0 before:top-[39px] before:h-0.5 before:bg-orange first:before:left-1/2 last:before:right-1/2">
                                <p class="h-8 font-semibold">{{ $stop['name'] }}</p>
                                <span class="relative mx-auto block size-4 rounded-full bg-orange"></span>
                                <p class="mt-2 font-mono text-xs text-orange">{{ $stop['note'] ?? '' }}</p>
                            </li>
                        @endforeach
                    </ol>
                </div>
            @endif
            @if ($html)<div class="prose-site mx-auto max-w-4xl {{ $dark ? 'text-white' : 'text-ink' }}">{!! $html !!}</div>@endif
            @if ($bullets)
                <ul class="mx-auto mt-4 flex max-w-4xl flex-wrap justify-center gap-3">@foreach ($bullets as $item)<li class="flex items-center gap-2 rounded-full border border-current/20 px-4 py-2 text-sm"><x-icon name="check" class="size-4 text-orange" />{{ $item }}</li>@endforeach</ul>
            @endif
            @if ($table)
                <div class="mt-6 overflow-x-auto" tabindex="0" role="region" aria-label="Comparison">
                    <table class="w-full min-w-[640px] border-collapse bg-white text-left text-sm text-navy">
                        <thead class="font-display text-lg">
                            <tr>@foreach ($table['head'] as $cell)<th scope="col" class="p-4 text-center {{ $loop->iteration === 2 ? 'bg-navy-soft text-white' : 'bg-[#f1ece4] text-navy-soft' }}">{{ $cell }}</th>@endforeach</tr>
                        </thead>
                        <tbody>
                            @foreach ($table['rows'] as $line)
                                <tr class="border-b border-black/5 odd:bg-black/[0.02]">
                                    @foreach ($line as $cell)
                                        @if ($loop->first)<th scope="row" class="p-4 font-medium">{{ $cell }}</th>@else<td class="p-4 text-ink {{ $loop->iteration === 2 ? 'bg-blue/5' : '' }}"><span class="flex items-start gap-2"><x-icon name="check" class="mt-0.5 size-4 shrink-0 text-orange" />{{ $cell }}</span></td>@endif
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
            @if (! $cards && ($block['images'] ?? []))
                <div class="mt-6 grid grid-cols-2 gap-4 md:grid-cols-4">
                    @foreach ($block['images'] as $image)
                        @if ($src = \App\Support\Img::url($image['src']))<x-img :src="$src" :alt="$image['alt'] ?? ''" class="aspect-[4/3] w-full rounded-card object-cover" />@endif
                    @endforeach
                </div>
            @endif
            @if ($stacked)
                <ul class="mt-6 grid gap-5 sm:grid-cols-2 {{ count($cards) % 3 === 0 && count($cards) > 6 ? 'lg:grid-cols-3' : 'lg:grid-cols-4' }}">
                    @foreach ($cards as $card)
                        <li class="relative flex flex-col overflow-hidden rounded-card bg-white text-navy shadow-card">
                            @if ($src = \App\Support\Img::url($card['image'] ?? null))<x-img :src="$src" alt="" class="aspect-square w-full object-cover" />@endif
                            <div class="flex flex-1 flex-col p-5">
                                <h3 class="font-display text-2xl font-bold">{{ $card['title'] }}</h3>
                                <p class="mt-2 text-sm leading-6 text-ink">{{ $card['text'] }}</p>
                                @if (str_starts_with((string) ($card['url'] ?? ''), '/'))
                                    <a href="{{ $card['url'] }}" class="mt-4 w-fit rounded-button bg-orange px-6 py-2 text-sm font-semibold text-navy after:absolute after:inset-0">{{ ($card['button'] ?? null) ?: 'Explore Now' }}<span class="sr-only">: {{ $card['title'] }}</span></a>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            @elseif ($regionTiles)
                @php($n = count($cards))
                <ul class="mt-8 grid gap-4 sm:grid-cols-2 {{ $n === 7 ? 'lg:grid-cols-4 lg:auto-rows-[minmax(300px,auto)]' : 'lg:grid-cols-3' }}">
                    @foreach ($cards as $i => $card)
                        @php($wide = $n === 7 && $i >= 5)
                        <li class="group/region relative isolate flex min-h-[300px] flex-col justify-end overflow-hidden rounded-card bg-navy p-6 text-left text-white shadow-card {{ $n === 7 && $i === 0 ? 'sm:col-span-2 lg:row-span-2' : '' }} {{ $wide ? 'lg:col-span-2' : '' }}">
                            <x-img :src="\App\Support\Img::url($card['image'])" alt="" class="absolute inset-0 -z-20 size-full object-cover transition-transform duration-700 group-hover/region:scale-105" />
                            <span class="absolute inset-0 -z-10 bg-gradient-to-t from-navy via-navy/45 to-navy/5"></span>
                            <span class="absolute left-5 top-5 flex size-9 items-center justify-center rounded-full bg-white/95 text-orange-ink shadow"><x-icon name="train" class="size-5" /></span>
                            <h3 class="font-display font-bold uppercase leading-none {{ $n === 7 && $i === 0 ? 'text-4xl md:text-5xl' : 'text-3xl' }}">{{ $card['title'] }}</h3>
                            @php($names = preg_match('/\b(of|and|the|republic|kingdom)\b/i', $card['text']) ? [$card['text']] : preg_split('/\s+/', trim($card['text'])))
                            <p class="mt-3 flex flex-wrap items-center gap-x-2 gap-y-1 font-condensed text-sm font-semibold uppercase tracking-[0.16em] text-white/90">
                                <x-icon name="pin" class="size-4 text-orange" />
                                @foreach ($names as $name)<span>{{ $name }}</span>@if (! $loop->last)<span class="text-orange" aria-hidden="true">·</span>@endif @endforeach
                            </p>
                            <a href="{{ $card['url'] }}" class="mt-5 inline-flex w-fit items-center gap-2 font-condensed text-base font-semibold uppercase tracking-widest after:absolute after:inset-0 group-hover/region:text-orange">{{ $card['button'] }}<x-icon name="arrow-right" class="size-5 transition-transform group-hover/region:translate-x-1.5" /><span class="sr-only">: {{ $card['title'] }}</span></a>
                            <span class="absolute inset-x-0 bottom-0 h-1 origin-left scale-x-0 bg-orange transition-transform duration-500 group-hover/region:scale-x-100"></span>
                        </li>
                    @endforeach
                </ul>
            @elseif ($tiles)
                @php($row = ($block['carousel'] ?? false) && count($cards) > 3)
                <div class="relative mt-6" @if ($row) x-data="carousel" @endif>
                @if ($row)
                    <button type="button" class="arrow left-0" @click="move(-1)" aria-label="Previous"><x-icon name="chevron-left" /></button>
                    <button type="button" class="arrow right-0" @click="move(1)" aria-label="Next"><x-icon name="chevron-right" /></button>
                @endif
                <ul @if ($row) x-ref="track" class="track" tabindex="0" @else class="grid gap-4 sm:grid-cols-2 {{ count($cards) % 4 === 0 && count($cards) < 12 ? 'lg:grid-cols-4' : 'lg:grid-cols-3' }}" @endif>
                    @foreach ($cards as $card)
                        @php($link = str_starts_with((string) ($card['url'] ?? ''), '/') ? $card['url'] : null)
                        {{-- Numbered tiles end in an orange bar; tiles with only a name carry it on a white strip. --}}
                        @php($numbered = ctype_digit($card['label'] ?? ''))
                        @php($named = ! ($card['text'] ?? null) && ! ($card['button'] ?? null))
                        <li class="{{ $row ? 'slide' : '' }} relative flex flex-col overflow-hidden rounded-card bg-navy text-white">
                            <div class="relative isolate flex min-h-[300px] flex-1 flex-col justify-end {{ $named ? 'p-3' : 'p-5' }}">
                                @if ($src = \App\Support\Img::url($card['image'] ?? null))<x-img :src="$src" alt="" class="absolute inset-0 -z-20 size-full object-cover" />@endif
                                @if ($named)
                                    <h3 class="bg-white/90 py-2 text-center font-display text-xl font-bold text-navy">@if ($link)<a href="{{ $link }}" class="after:absolute after:inset-0">{{ $card['title'] }}</a>@else{{ $card['title'] }}@endif</h3>
                                @else
                                    <div class="absolute inset-0 -z-10 bg-gradient-to-t from-navy via-navy/40 to-transparent"></div>
                                    @if ($card['label'] ?? null)<p class="font-display text-orange">{{ $card['label'] }}</p>@endif
                                    <h3 class="font-display text-2xl font-bold">{{ $card['title'] }}</h3>
                                    @if ($card['text'] ?? null)<p class="mt-2 text-sm leading-6 {{ $link ? 'line-clamp-4' : '' }}">{{ $card['text'] }}</p>@endif
                                    @if ($link && ! $numbered)
                                        <a href="{{ $link }}" class="mt-4 w-fit rounded-button border border-white px-5 py-2 text-sm font-semibold after:absolute after:inset-0 hover:bg-white hover:text-navy">{{ ($card['button'] ?? null) ?: 'Explore Now' }}<span class="sr-only">: {{ $card['title'] }}</span></a>
                                    @endif
                                @endif
                            </div>
                            @if ($numbered && ! $named)
                                @if ($link)
                                    <a href="{{ $link }}" class="flex justify-between bg-orange text-navy px-5 py-3 text-sm font-semibold after:absolute after:inset-0">{{ ($card['button'] ?? null) ?: 'Explore Now' }}<span class="sr-only">: {{ $card['title'] }}</span><span aria-hidden="true">→</span></a>
                                @else
                                    <button type="button" @click="$dispatch('open-quote')" class="flex justify-between bg-orange text-navy px-5 py-3 text-sm font-semibold after:absolute after:inset-0">{{ ($card['button'] ?? null) ?: 'Explore Now' }}<span class="sr-only">: {{ $card['title'] }}</span><span aria-hidden="true">→</span></button>
                                @endif
                            @endif
                        </li>
                    @endforeach
                </ul>
                </div>
            @elseif ($ticket)
                {{-- "Ticket" panels: number and topic along the top, seat stub along the bottom. --}}
                <ul class="mt-8 grid gap-5 sm:grid-cols-2 {{ count($cards) % 3 === 0 ? 'lg:grid-cols-3' : 'lg:grid-cols-4' }}">
                    @foreach ($cards as $card)
                        @php($parts = array_pad(explode(' · ', $card['label'] ?? '', 2), 2, ''))
                        <li class="flex flex-col border p-6 {{ $dark ? 'border-white/10 bg-white/5' : 'border-dashed border-black/20 bg-white text-navy' }}">
                            <p class="flex justify-between gap-3 pb-3 text-xs font-bold uppercase {{ $dark ? 'border-b border-white/15 text-white' : 'text-orange' }}">
                                <span>{{ $parts[0] }}</span>
                                @if ($parts[1])<span class="flex items-center gap-1.5">@if ($dark)<span class="size-1.5 rounded-full bg-orange"></span>@endif{{ $parts[1] }}</span>@endif
                            </p>
                            <h3 class="mt-4 font-display text-2xl font-bold leading-tight {{ $dark ? '' : 'text-navy-soft' }}">{{ $card['title'] }}</h3>
                            @if ($card['text'] ?? null)<p class="mt-2 text-sm leading-6 {{ $dark ? 'text-white/90' : 'text-ink' }}">{{ $card['text'] }}</p>@endif
                            @if ($card['stub'] ?? null)
                                <p class="mt-auto pt-8" aria-hidden="true"><span class="flex justify-between border-t border-dotted border-current/30 pt-4 text-[11px] font-semibold uppercase opacity-40">@foreach ($card['stub'] as $seat)<span>{{ $seat }}</span>@endforeach</span></p>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @elseif ($cards)
                <ul class="mt-6 grid gap-4 sm:grid-cols-2 {{ count($cards) % 4 === 0 ? 'lg:grid-cols-4' : 'lg:grid-cols-3' }}">
                    @foreach ($cards as $card)
                        <li class="rounded-card border p-6 {{ $dark ? 'border-white/20' : 'border-black/10 bg-white text-navy' }}">
                            @if ($card['label'] ?? null)<p class="mb-3 font-mono text-xs font-bold uppercase tracking-widest text-orange">{{ $card['label'] }}</p>@else<x-icon :name="$icon($card['title'])" class="mb-3 size-9 text-orange" />@endif
                            <h3 class="font-display text-xl font-bold">{{ $card['title'] }}</h3>
                            @if ($card['text'] ?? null)<p class="mt-2 text-sm leading-6 opacity-80">{{ $card['text'] }}</p>@endif
                            @if (str_starts_with((string) ($card['url'] ?? ''), '/'))<a href="{{ $card['url'] }}" class="mt-3 inline-block text-sm font-semibold text-orange underline">{{ ($card['button'] ?? null) ?: 'Read more' }}<span class="sr-only">: {{ $card['title'] }}</span></a>@endif
                        </li>
                    @endforeach
                </ul>
            @endif
            @if ($faqs)
                <div class="mx-auto mt-4 max-w-4xl space-y-3">
                    @foreach ($faqs as $faq)
                        <details class="rounded-card border border-black/10 bg-white text-navy" @if ($loop->first) open @endif>
                            <summary class="cursor-pointer p-4 font-display text-lg font-semibold">{{ $faq['q'] }}</summary>
                            <div class="prose-site px-4 pb-2 text-ink">{!! \App\Support\Img::html($faq['a']) !!}</div>
                        </details>
                    @endforeach
                </div>
            @endif
        @endif
    </div>
</section>
@endif
