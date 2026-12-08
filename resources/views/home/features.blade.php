@php($features = collect($content['features'])->where('verified', true))
<section class="bg-[#f5f5f5] py-12" aria-label="What you can expect">
    <ul class="mx-auto grid max-w-[1440px] gap-10 px-4 sm:grid-cols-2 {{ $features->count() >= 4 ? 'lg:grid-cols-4' : 'lg:max-w-[760px]' }}">
        @foreach ($features as $feature)
            <li class="mx-auto max-w-[280px] text-center">
                <x-icon :name="$feature['icon']" class="mx-auto size-[70px] text-navy-soft" />
                <h2 class="mt-5 font-display text-2xl font-semibold text-navy">{{ $feature['title'] }}</h2>
                <p class="mt-4 font-display leading-6 text-muted">{{ $feature['text'] }}</p>
            </li>
        @endforeach
    </ul>
</section>
