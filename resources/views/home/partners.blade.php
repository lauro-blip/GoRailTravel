<section class="bg-[#f5faff] px-4 py-20 text-center">
    <p class="eyebrow">Partners</p>
    <h2 class="section-title mt-2">Our <span class="headline-accent">Partners</span></h2>
    <p class="eyebrow-sub">The companies we work with to put your journey together.</p>
    {{-- Slides on its own, slowly and without a break; hover or keyboard focus pauses it. --}}
    @php($reps = max(1, (int) ceil(10 / max(1, $partners->count()))))
    <div class="partner-strip mx-auto mt-10 max-w-[1360px] overflow-hidden motion-reduce:overflow-x-auto" aria-label="Our partners">
        <div class="partner-track flex w-max" style="--partner-time: {{ max(24, $partners->count() * $reps * 4) }}s">
            @foreach ([false, true] as $copy)
                <ul class="flex shrink-0 items-center" @if ($copy) aria-hidden="true" @endif>
                    @for ($r = 0; $r < $reps; $r++)
                        @foreach ($partners as $partner)
                            <li class="grid w-[170px] shrink-0 place-items-center px-5 sm:w-[220px]">
                                <x-img :src="$partner->image" :alt="$copy || $r ? '' : $partner->title" class="h-20 w-full object-contain" />
                            </li>
                        @endforeach
                    @endfor
                </ul>
            @endforeach
        </div>
    </div>
</section>
