@extends('layouts.app')

@php
    use App\Support\Img;

    $gallery = Img::urls($package->gallery) ?: array_filter([Img::url($package->social_image)]);
    $gallerySets = array_map(fn ($g) => Img::srcset($g), array_values($gallery));
    $days = $package->itineraryDays->sortBy('sort_order')->values();
    $features = ['train' => 'Scenic First-Class Rail Travel', 'user' => 'Expert Local Guides', 'briefcase' => 'Handpicked Accommodations',
                 'clipboard' => 'Seamless Itinerary Planning', 'users' => 'Inclusive Excursion Activities', 'route' => 'Luggage Handling Services'];
@endphp

@section('content')
    <div class="mx-auto grid max-w-[1400px] items-center gap-8 px-4 py-10 md:py-14 lg:grid-cols-[1fr_1.8fr] lg:gap-10">
        <div>
            @if ($country = $package->countries->first())
                <p class="inline-block border-b-[3px] border-orange pb-3 font-display text-4xl font-bold text-navy md:text-5xl">{{ $country->name }}</p>
            @endif
            <h1 class="mt-4 w-fit border-b-[3px] border-orange pb-3 font-display text-2xl font-bold text-navy md:text-3xl">{{ $package->title }}</h1>
            @if ($package->summary)<p class="mt-4 leading-7">{{ $package->summary }}</p>@endif
        </div>
        @if ($gallery)
            <div x-data="{ current: 0 }" class="min-w-0">
                <img src="{{ $gallery[0] }}" :src="@js(array_values($gallery))[current]" @if ($gallerySets[0]) srcset="{{ $gallerySets[0] }}" :srcset="@js($gallerySets)[current]" sizes="(min-width: 1024px) 760px, 100vw" @endif alt="{{ $package->title }}" fetchpriority="high" class="aspect-[16/9] w-full rounded-card object-cover">
                @if (count($gallery) > 1)
                    <div class="mt-2 flex gap-2 overflow-x-auto">
                        @foreach ($gallery as $i => $image)
                            <button type="button" @click="current = {{ $i }}" class="w-24 shrink-0 border-2" :class="current === {{ $i }} ? 'border-orange' : 'border-transparent'" aria-label="Show photo {{ $i + 1 }}">
                                <img src="{{ $image }}" @if ($gallerySets[$i] ?? null) srcset="{{ $gallerySets[$i] }}" sizes="96px" @endif alt="" loading="lazy" decoding="async" class="aspect-[4/3] w-full object-cover">
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>
        @endif
    </div>

    <div class="space-y-5 bg-navy px-3 py-6 md:px-4">
        <section class="mx-auto max-w-[1300px] rounded-card bg-white p-6 text-center text-navy md:p-10">
            <p class="eyebrow mb-2">Your Journey</p>
                <h2 class="font-display text-3xl font-bold">Package Details</h2>
            @if ($package->duration_days)<p class="mt-4 font-display text-xl"><strong>Duration:</strong> {{ $package->duration_days }} Days</p>@endif
            @if ($package->route)
                <ol class="mt-4 flex flex-wrap items-center justify-center gap-x-2 gap-y-1 text-muted">
                    @foreach ($package->route as $stop)
                        <li class="flex items-center gap-1"><x-icon name="pin" class="size-4" />{{ $stop }}@unless ($loop->last)<x-icon name="arrow-right" class="ml-1 size-4" />@endunless</li>
                    @endforeach
                </ol>
            @endif
            @if ($package->verifiedOriginalPrice())<p class="mt-4 text-muted line-through">From ${{ number_format($package->verifiedOriginalPrice()) }}</p>@endif
            <p class="mt-3 font-display text-4xl font-bold">{{ $package->price ? 'From $'.number_format($package->price) : 'Price on request' }}</p>
            <a href="#enquire" class="mt-5 inline-block rounded-button bg-blue px-8 py-3 text-lg font-semibold text-white hover:bg-navy">Check Availability</a>
        </section>

        @if ($days->isNotEmpty())
            <section class="mx-auto max-w-[1300px] rounded-card bg-white p-4 md:p-10">
                <div class="text-center"><p class="eyebrow mb-2">Day by Day</p></div>
                <h2 class="text-center font-display text-3xl font-bold text-navy">Detailed Itinerary</h2>
                @if ($package->description)<div class="prose-site mx-auto mt-3 max-w-3xl text-center">{!! Img::html($package->description) !!}</div>@endif
                @if ($cover = $gallery[0] ?? null)<x-img :src="$cover" :alt="$package->title" class="mt-5 max-h-[620px] w-full rounded-card object-cover" />@endif
                <div class="mt-5 flex flex-wrap items-center justify-between gap-4 border-b border-black/20 pb-4 text-navy">
                    <div class="flex items-center gap-3">
                        <x-icon name="pin" class="size-9 text-orange" />
                        <p class="font-display text-2xl font-bold leading-tight">{{ $package->title }}@if ($package->duration_days)<span class="block text-base">{{ $package->duration_days }} Day Tour</span>@endif</p>
                    </div>
                    @if ($package->price)<p class="ml-auto text-right font-display font-bold leading-tight">From<span class="block text-3xl">${{ number_format($package->price) }}</span></p>@endif
                </div>
                <div class="mt-5 space-y-3">
                    @foreach ($days as $day)
                        <details class="group rounded-[3px] bg-[#dff0ff]">
                            <summary class="flex cursor-pointer list-none items-center justify-between gap-3 p-4 font-condensed text-lg font-semibold uppercase text-navy [&::-webkit-details-marker]:hidden">
                                <span>Day {{ $day->day_number }}: {{ $day->title }}</span>
                                <span class="grid size-7 place-items-center rounded-full bg-blue text-white transition-transform group-open:rotate-90"><x-icon name="chevron-right" class="size-4" /></span>
                            </summary>
                            <div class="bg-white px-4 py-4">
                                {{-- Most day descriptions already carry the picture. --}}
                                @if (! str_contains((string) $day->body, '<img') && ($image = Img::url($day->images[0] ?? null)))<x-img :src="$image" alt="" class="mb-4 max-h-[420px] w-full rounded-card object-cover" />@endif
                                <div class="prose-site">{!! Img::html($day->body) !!}</div>
                                @php($facts = array_filter(['From' => $day->start_location, 'To' => $day->end_location, 'Train' => $day->train_route, 'Journey time' => $day->travel_duration, 'Operator' => $day->rail_operator, 'Ferry' => $day->has_ferry ? 'Yes' : null, 'Overnight' => $day->accommodation, 'Meals' => $day->meals, 'Activities' => $day->activities]))
                                @if ($facts)
                                    <dl class="grid gap-x-6 gap-y-1 text-sm sm:grid-cols-2">@foreach ($facts as $term => $text)<div><dt class="inline font-bold">{{ $term }}:</dt> <dd class="inline">{{ $text }}</dd></div>@endforeach</dl>
                                @endif
                            </div>
                        </details>
                    @endforeach
                </div>
            </section>
        @endif

        @php($panels = array_filter(['Tour Highlights' => $package->highlights, 'Overnights' => $package->overnights, 'Map' => $package->map, 'Package Includes' => $package->publicIncludes(),
            'Not Included' => $package->excludes, 'Your Trains' => $package->train_details, 'Meals' => $package->meals ? '<p>'.e($package->meals).'</p>' : null]))
        @if ($panels)
            <section class="mx-auto max-w-[1300px] space-y-3 rounded-card bg-white p-4 md:p-10">
                @foreach ($panels as $heading => $html)
                    <details>
                        <summary class="cursor-pointer bg-navy-soft px-4 py-3 font-condensed text-lg font-semibold uppercase tracking-wider text-white">{{ $heading }}</summary>
                        <div class="prose-site border border-black/10 p-4">{!! Img::html($html) !!}</div>
                    </details>
                @endforeach
            </section>
        @endif

        <section class="mx-auto max-w-[1300px] rounded-card bg-white p-5 md:p-10" id="enquire">
            <div class="mx-auto max-w-2xl">
                <div class="text-center"><p class="eyebrow mb-2">Get a Quote</p></div>
                <h2 class="text-center font-display text-3xl font-bold text-navy">Enquire Now!</h2>
                <p class="mb-6 text-center">Check availability and start your booking…</p>
                <x-enquiry-form form="package" id="page-form" :context="$context" />
                <p class="mt-3 text-center"><button type="button" @click="$dispatch('open-quote', { kind: 'question' })" class="text-blue underline">Ask Us A Question</button></p>
            </div>
        </section>
    </div>

    @if ($offer)
        <section class="bg-navy-soft px-4 py-10 text-center text-white">
            <h2 class="font-display text-3xl font-bold">{{ $offer->title }}</h2>
            <p class="mx-auto mt-3 max-w-2xl">{{ $offer->description }}</p>
            <button type="button" @click="$dispatch('open-quote')" class="btn-primary mt-5">{{ $offer->cta_label ?: 'Get Offers Now!' }}</button>
        </section>
    @endif

    @if ($testimonials->isNotEmpty())
        <section class="px-4 py-14 text-center">
            <div class="text-center"><p class="eyebrow">Testimonials</p></div>
        <h2 class="section-title mt-2">What Our Customers Are Saying</h2>
            <div class="mx-auto mt-8 grid max-w-[1300px] gap-5 md:grid-cols-3">
                @foreach ($testimonials as $item)<figure class="rounded-card p-6 shadow-card"><blockquote>“{{ $item->body }}”</blockquote><figcaption class="mt-3 font-bold">{{ $item->author }}</figcaption></figure>@endforeach
            </div>
        </section>
    @endif

    <section class="px-4 py-14 text-center">
        <p class="eyebrow mb-2">Tour Features</p>
        <h2 class="font-display text-3xl font-bold text-navy">Our Special Tour Features</h2>
        <ul class="mx-auto mt-8 grid max-w-[1300px] grid-cols-2 gap-3 md:grid-cols-3 lg:grid-cols-6">
            @foreach ($features as $icon => $text)<li class="flex flex-col items-center gap-3 bg-navy p-5 font-display font-bold text-white"><x-icon :name="$icon" class="size-10 text-orange" />{{ $text }}</li>@endforeach
        </ul>
    </section>

    @if ($related->isNotEmpty())
        <section class="px-4 pb-16">
            <div class="text-center"><p class="eyebrow mb-2">More Journeys</p></div>
            <h2 class="section-title text-center">You Might Also Love These Tour Packages</h2>
            <div class="mx-auto mt-8 grid max-w-[1300px] gap-4 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($related as $other)<x-package-card :package="$other" />@endforeach
            </div>
        </section>
    @endif
@endsection
