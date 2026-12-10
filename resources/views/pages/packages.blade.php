<section class="px-4 py-14 md:py-20" id="packages">
    <div class="mx-auto max-w-[1400px] text-navy">
        @include('pages.blocks.heading', ['block' => $packageHeading])
        @if (($packageHeading['html'] ?? null) && ! isset($packageHeading['cards']))<div class="prose-site mx-auto mb-6 max-w-4xl text-center text-ink">{!! \App\Support\Img::html($packageHeading['html']) !!}</div>@endif
        <form method="get" action="{{ $path }}#packages" class="mb-5 flex flex-wrap items-end gap-3 text-sm">
            @foreach (['days' => ['Duration', ['' => 'Any length', 'short' => 'Up to 7 days', 'medium' => '8 to 11 days', 'long' => '12 days or more']],
                       'budget' => ['Price per person', ['' => 'Any price', '2000' => 'Up to $2,000', '4000' => 'Up to $4,000', '6000' => 'Up to $6,000']],
                       'sort' => ['Sort by', ['' => 'Recommended', 'price' => 'Price: low to high', 'price-desc' => 'Price: high to low', 'duration' => 'Shortest first']]] as $name => [$text, $choices])
                <label class="font-semibold">{{ $text }}
                    <select name="{{ $name }}" class="mt-1 block rounded-md border border-black/15 bg-white px-3 py-2 font-normal">
                        @foreach ($choices as $key => $choice)<option value="{{ $key }}" @selected(request()->query($name) === (string) $key)>{{ $choice }}</option>@endforeach
                    </select>
                </label>
            @endforeach
            <button class="btn-outline py-2">Filter</button>
        </form>
        @if ($packages->total())
            <p class="mb-3 text-sm text-muted">Showing {{ $packages->firstItem() }}–{{ $packages->lastItem() }} of {{ $packages->total() }} packages</p>
            <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($packages as $package)<x-package-card :package="$package" />@endforeach
            </div>
            @if ($packages->hasPages())
                <nav class="mt-8 flex flex-wrap justify-center gap-2" aria-label="Package pages">
                    @for ($n = 1; $n <= $packages->lastPage(); $n++)
                        <a href="{{ $packages->url($n) }}#packages" class="grid size-10 place-items-center rounded-button border {{ $n === $packages->currentPage() ? 'border-orange bg-orange text-white' : 'border-black/15' }}" @if ($n === $packages->currentPage()) aria-current="page" @endif>{{ $n }}</a>
                    @endfor
                </nav>
            @endif
        @else
            <p class="text-center text-muted">No packages match those choices. <a class="text-blue underline" href="{{ $path }}">Show all</a></p>
        @endif
    </div>
</section>
