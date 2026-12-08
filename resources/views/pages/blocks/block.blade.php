@php
    $cards = $block['cards'] ?? [];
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
    $picture = \App\Support\Img::url($block['images'][0]['src'] ?? ($block['bg'] ?? null));
    $split = ! $cards && ! $faqs && $picture && ($html || $bullets);
    $dark = $cards && ! $tiles && ($block['bg'] ?? null);
    // Headings with nothing under them (their widgets are generated from the database) are left out.
    $empty = ! $cards && ! $faqs && ! $bullets && ! $html && ! ($block['images'] ?? []);
@endphp
@unless ($empty)
<section class="px-4 py-12 md:py-16 {{ $dark ? 'bg-navy text-white' : ($index % 2 ? 'bg-[#f6f4ef] text-navy' : 'text-navy') }}">
    <div class="mx-auto max-w-[1300px]">
        @if ($split)
            <div class="grid items-center gap-8 md:grid-cols-2 md:gap-14">
                <x-img :src="$picture" :alt="$block['title'] ?? ''" class="aspect-[4/3] w-full rounded-card object-cover {{ $index % 2 ? 'md:order-2' : '' }}" />
                <div>
                    @if ($block['eyebrow'] ?? null)<p class="eyebrow mb-2">{{ $block['eyebrow'] }}</p>@endif
                    @if ($block['title'] ?? null)<h2 class="font-display text-3xl font-bold leading-tight md:text-[40px]">{{ $block['title'] }}</h2>@endif
                    <div class="prose-site mt-4 text-ink">{!! $html !!}</div>
                    @if ($bullets)
                        <ul class="space-y-2">@foreach ($bullets as $item)<li class="flex items-start gap-2"><x-icon name="check" class="mt-1 size-4 text-orange" />{{ $item }}</li>@endforeach</ul>
                    @endif
                    <button type="button" @click="$dispatch('open-quote')" class="btn-primary mt-6">Plan My Journey</button>
                </div>
            </div>
        @else
            @include('pages.blocks.heading')
            @if ($html)<div class="prose-site mx-auto max-w-4xl {{ $dark ? 'text-white' : 'text-ink' }}">{!! $html !!}</div>@endif
            @if ($bullets)
                <ul class="mx-auto mt-4 flex max-w-4xl flex-wrap justify-center gap-3">@foreach ($bullets as $item)<li class="flex items-center gap-2 rounded-full border border-current/20 px-4 py-2 text-sm"><x-icon name="check" class="size-4 text-orange" />{{ $item }}</li>@endforeach</ul>
            @endif
            @if (! $cards && ($block['images'] ?? []))
                <div class="mt-6 grid grid-cols-2 gap-4 md:grid-cols-4">
                    @foreach ($block['images'] as $image)
                        @if ($src = \App\Support\Img::url($image['src']))<x-img :src="$src" :alt="$image['alt'] ?? ''" class="aspect-[4/3] w-full rounded-card object-cover" />@endif
                    @endforeach
                </div>
            @endif
            @if ($tiles)
                <ul class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($cards as $card)
                        <li class="relative isolate flex min-h-[300px] flex-col justify-end overflow-hidden rounded-card bg-navy p-5 text-white">
                            @if ($src = \App\Support\Img::url($card['image'] ?? null))<x-img :src="$src" alt="" class="absolute inset-0 -z-20 size-full object-cover" />@endif
                            <div class="absolute inset-0 -z-10 bg-gradient-to-t from-navy via-navy/40 to-transparent"></div>
                            <h3 class="font-display text-2xl font-bold">{{ $card['title'] }}</h3>
                            @if ($card['text'] ?? null)<p class="mt-2 line-clamp-4 text-sm leading-6">{{ $card['text'] }}</p>@endif
                            @if (str_starts_with((string) ($card['url'] ?? ''), '/'))
                                <a href="{{ $card['url'] }}" class="mt-4 w-fit rounded-button border border-white px-5 py-2 text-sm font-semibold after:absolute after:inset-0 hover:bg-white hover:text-navy">{{ ($card['button'] ?? null) ?: 'Explore Now' }}<span class="sr-only">: {{ $card['title'] }}</span></a>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @elseif ($cards)
                <ul class="mt-6 grid gap-4 sm:grid-cols-2 {{ count($cards) % 4 === 0 ? 'lg:grid-cols-4' : 'lg:grid-cols-3' }}">
                    @foreach ($cards as $card)
                        <li class="rounded-card border p-6 {{ $dark ? 'border-white/20' : 'border-black/10 bg-white text-navy' }}">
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
@endunless
