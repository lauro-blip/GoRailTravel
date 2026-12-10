@php($hero = $content['hero'])
<section class="relative isolate flex min-h-[640px] flex-col items-center overflow-hidden bg-navy pb-8 pt-24 text-center text-white xl:min-h-[981px] xl:pt-[145px]" x-data="slideshow({{ count($hero['images']) }})">
    @foreach ($hero['images'] as $i => $image)
        <img src="{{ $image }}" srcset="{{ str_replace('.webp', '-800.webp', $image) }} 800w, {{ $image }} 1920w" sizes="100vw" alt="" width="1920" height="1080"
             @if ($i === 0) fetchpriority="high" @else loading="lazy" @endif
             class="absolute inset-0 -z-20 size-full object-cover transition-opacity duration-1000 {{ $i ? 'opacity-0' : '' }}"
             :class="current === {{ $i }} ? 'opacity-100' : 'opacity-0'">
    @endforeach
    <div class="absolute inset-0 -z-10 bg-navy/40"></div>

    @php($stats = $claims->only(['tour_locations', 'train_tours', 'guides']))
    @if ($stats->isNotEmpty())
        <ul class="mb-5 flex flex-wrap justify-center divide-x divide-white/50 text-sm uppercase">
            @foreach ($stats as $stat)<li class="px-3">{{ $stat->value }} {{ $stat->label }}</li>@endforeach
        </ul>
    @endif

    <h1 class="px-3 font-display text-3xl font-bold uppercase leading-tight md:text-[52px]">
        {{ $hero['title'] }}
        <span class="mx-auto mt-2 block w-fit border-b-2 border-amber px-1 pb-1 font-bold italic text-amber">{{ $hero['badge'] }}</span>
    </h1>
    <p class="mt-5 px-4 font-display text-base font-normal leading-snug md:text-[22px]">
        @foreach ($hero['subtitle'] as $line)<span class="md:block">{{ $line }} </span>@endforeach
    </p>

    @include('partials.season-survey', ['class' => 'mt-4 w-[calc(100%-2rem)] max-w-[680px]', 'question' => $hero['survey_question'], 'wide' => true])

    {{-- A count of deals is a claim: shown only once a verified "deals" figure exists. --}}
    @if ($claims->has('deals'))<p class="mt-8 font-condensed text-3xl font-semibold md:text-4xl">{{ $hero['deals'] }}</p>@endif

    @php($badges = $claims->only(['travellers', 'google_rating', 'since']))
    @if ($badges->isNotEmpty())
        <ul class="mt-4 flex flex-wrap justify-center gap-4 px-4">
            @foreach ($badges as $badge)
                @php($parts = match ($badge->key) { 'travellers' => ['Trusted by', 'Luxury Travelers'], 'google_rating' => ['Rated', 'on Google'], default => [$badge->label, ''] })
                <li class="rounded-md border border-white/50 bg-white/20 px-6 py-3 text-xs font-bold">{{ $parts[0] }} <span class="text-amber">{{ $badge->value }}</span> {{ $parts[1] }}</li>
            @endforeach
        </ul>
    @endif

    <div class="mt-6 w-full max-w-[1300px] overflow-hidden" aria-label="Places on our rail routes">
        <div class="ticker flex w-max">
            @foreach ([false, true] as $copy)
                <ul class="flex items-center" @if ($copy) aria-hidden="true" @endif>
                    @foreach ($hero['route'] as $stop)
                        <li class="flex items-center gap-1.5 whitespace-nowrap font-display text-lg font-semibold">
                            <x-icon name="pin" class="size-5" />{{ $stop }}<x-icon name="arrow-right" class="mx-5 size-6 text-white/70" />
                        </li>
                    @endforeach
                </ul>
            @endforeach
        </div>
    </div>
</section>
