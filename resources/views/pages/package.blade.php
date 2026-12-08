@extends('layouts.app')

@php
    use App\Support\Img;

    $gallery = Img::urls($package->gallery) ?: array_filter([Img::url($package->social_image)]);
    $days = $package->itineraryDays->sortBy('sort_order')->values();
    $features = ['train' => 'Scenic First-Class Rail Travel', 'user' => 'Expert Local Guides', 'briefcase' => 'Handpicked Accommodations',
                 'clipboard' => 'Seamless Itinerary Planning', 'users' => 'Inclusive Excursion Activities', 'route' => 'Luggage Handling Services'];
@endphp

@section('content')
    <div class="mx-auto grid max-w-[1400px] items-center gap-5 px-4 py-6 lg:grid-cols-[1fr_1.8fr]">
        <h1 class="border-y-[3px] border-orange py-4 font-display text-3xl font-bold text-navy md:text-4xl">{{ $package->title }}</h1>
        @if ($gallery)
            <div x-data="{ current: 0 }">
                <img src="{{ $gallery[0] }}" :src="@js($gallery)[current]" alt="{{ $package->title }}" fetchpriority="high" class="aspect-[16/9] w-full rounded-card object-cover">
                @if (count($gallery) > 1)
                    <div class="mt-2 flex gap-2 overflow-x-auto">
                        @foreach ($gallery as $i => $image)
                            <button type="button" @click="current = {{ $i }}" class="w-24 shrink-0 border-2" :class="current === {{ $i }} ? 'border-orange' : 'border-transparent'" aria-label="Show photo {{ $i + 1 }}">
                                <img src="{{ $image }}" alt="" loading="lazy" class="aspect-[4/3] w-full object-cover">
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>
        @endif
    </div>

    <div class="space-y-5 bg-navy px-3 py-6 md:px-4">
        <section class="mx-auto max-w-[1300px] rounded-card bg-white p-6 text-center text-navy md:p-10">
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

        @if ($package->description)
            <section class="mx-auto max-w-[1300px] rounded-card bg-white p-6 md:p-10"><div class="prose-site">{!! Img::html($package->description) !!}</div></section>
        @endif

        @if ($days->isNotEmpty())
            <section class="mx-auto max-w-[1300px] rounded-card bg-white p-4 md:p-10">
                <h2 class="text-center font-display text-3xl font-bold text-navy">Detailed Itinerary</h2>
                <div class="mt-6 space-y-3">
                    @foreach ($days as $day)
                        <details class="rounded-card border border-black/10" @if ($loop->first) open @endif>
                            <summary class="cursor-pointer p-4 font-display text-lg font-semibold text-navy"><span class="text-orange">Day {{ $day->day_number }}</span> · {{ $day->title }}</summary>
                            <div class="px-4 pb-4">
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
            <h2 class="section-title">What Our Customers Are Saying</h2>
            <div class="mx-auto mt-8 grid max-w-[1300px] gap-5 md:grid-cols-3">
                @foreach ($testimonials as $item)<figure class="rounded-card p-6 shadow-card"><blockquote>“{{ $item->body }}”</blockquote><figcaption class="mt-3 font-bold">{{ $item->author }}</figcaption></figure>@endforeach
            </div>
        </section>
    @endif

    <section class="px-4 py-14 text-center">
        <h2 class="font-display text-3xl font-bold text-navy">Our Special Tour Features</h2>
        <ul class="mx-auto mt-8 grid max-w-[1300px] grid-cols-2 gap-3 md:grid-cols-3 lg:grid-cols-6">
            @foreach ($features as $icon => $text)<li class="flex flex-col items-center gap-3 bg-navy p-5 font-display font-bold text-white"><x-icon :name="$icon" class="size-10 text-orange" />{{ $text }}</li>@endforeach
        </ul>
    </section>

    @if ($related->isNotEmpty())
        <section class="px-4 pb-16">
            <h2 class="section-title text-center">You Might Also Love These Tour Packages</h2>
            <div class="mx-auto mt-8 grid max-w-[1300px] gap-4 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($related as $other)<x-package-card :package="$other" />@endforeach
            </div>
        </section>
    @endif
@endsection
