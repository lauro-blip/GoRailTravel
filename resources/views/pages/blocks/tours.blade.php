{{-- Every tour of a country at once, as the previous country pages listed them. --}}
<section class="px-4 py-12 md:py-16" id="packages">
    <h2 class="sr-only">Rail packages</h2>
    <ul class="mx-auto grid max-w-[1300px] gap-6 md:grid-cols-2 lg:grid-cols-3">
        @foreach ($packages as $package)
            <li class="flex flex-col overflow-hidden rounded-card bg-white text-navy shadow-card">
                @php($image = \App\Support\Img::url($package->gallery[0] ?? null) ?? \App\Support\Img::url($package->social_image))
                @if ($image)<x-img :src="$image" :alt="$package->title" class="h-[275px] w-full object-cover" />@endif
                <div class="flex flex-1 flex-col p-5">
                    <h3 class="font-display text-xl font-bold leading-tight">{{ $package->title }}</h3>
                    <p class="mt-2 flex justify-between gap-3 text-sm text-ink">
                        @if ($package->duration_days)<span>{{ $package->duration_days }} Day Tour</span>@endif
                        @if ($package->verifiedReviewCount())<span><span class="text-amber" aria-hidden="true">&#9733;&#9733;&#9733;&#9733;&#9733;</span> {{ $package->verifiedReviewCount() }} reviews</span>@endif
                    </p>
                    <p class="mt-3 flex items-baseline gap-4 font-display">
                        @if ($package->verifiedOriginalPrice())<s class="text-lg text-muted">${{ number_format($package->verifiedOriginalPrice()) }}</s>@endif
                        @if ($package->price)<span class="text-2xl font-bold">From ${{ number_format($package->price) }}<small class="text-sm font-medium">pp</small></span>@else<span class="text-xl">Price on request</span>@endif
                    </p>
                    @if ($package->route)
                        <ul class="mt-3 flex flex-wrap gap-x-3 gap-y-1 text-sm text-ink">
                            @foreach ($package->route as $stop)<li class="flex items-center gap-1"><x-icon name="pin" class="size-3.5 text-muted" />{{ $stop }}@if (! $loop->last)<span aria-hidden="true">→</span>@endif</li>@endforeach
                        </ul>
                    @endif
                    <div class="mt-auto pt-6">
                        @if ($package->path())<a href="{{ $package->path() }}" class="text-sm font-semibold text-blue underline">More Info<span class="sr-only"> about {{ $package->title }}</span></a>@endif
                        <button type="button" @click="$dispatch('open-quote', { package: {{ $package->id }}, title: @js($package->title), nights: {{ (int) ($package->nights ?: max(0, (int) $package->duration_days - 1)) }}, country: @js($package->relationLoaded('countries') && $package->countries->count() === 1 ? $package->countries->first()->name : null) })" class="btn-primary mt-3 w-full">Get a Quote</button>
                    </div>
                </div>
            </li>
        @endforeach
    </ul>
</section>
