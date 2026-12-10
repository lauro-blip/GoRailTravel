<section class="bg-[#f9f8f4] px-4 py-20 text-center">
    <p class="eyebrow">Testimonials</p>
    <h2 class="section-title mt-2 !text-navy-soft">What Our Customers Are <span class="headline-accent">Saying</span></h2>
    <p class="eyebrow-sub">Words from travellers who have booked with us.</p>
    <div class="relative mx-auto mt-8 max-w-[1360px] text-left" x-data="carousel">
        <div class="track" x-ref="track">
            @foreach ($testimonials as $testimonial)
                <figure class="slide border-y-2 border-dashed border-white bg-navy p-7 font-display text-white">
                    <p class="mb-3 tracking-widest text-orange" aria-label="5 out of 5 stars">&#9733;&#9733;&#9733;&#9733;&#9733;</p>
                    <blockquote class="text-lg">&ldquo;{{ $testimonial->body }}&rdquo;</blockquote>
                    <figcaption class="mt-6 flex items-center gap-3 border-t border-dashed border-white/40 pt-5">
                        {{-- A page's own quote brings its portrait; otherwise the one copied for that name is used. --}}
                        @php($local = '/images/site/testimonials/'.\Illuminate\Support\Str::slug($testimonial->author).'.webp')
                        @php($face = \App\Support\Img::url($testimonial->image ?? null) ?? (is_file(public_path(ltrim($local, '/'))) ? $local : null))
                        @if ($face)<img src="{{ $face }}" alt="" loading="lazy" class="size-10 rounded-full object-cover">@endif
                        <span class="flex-1"><span class="block text-xl">{{ $testimonial->author }}</span><span class="text-sm">{{ $testimonial->review_date }}</span></span>
                        <svg viewBox="0 0 24 24" class="size-6" role="img" aria-label="Google review">
                            <path fill="#4285F4" d="M23 12.27c0-.82-.07-1.6-.2-2.36H12v4.47h6.17a5.28 5.28 0 0 1-2.29 3.46v2.87h3.71C21.76 18.71 23 15.77 23 12.27z"/>
                            <path fill="#34A853" d="M12 23.5c3.1 0 5.7-1.03 7.59-2.79l-3.71-2.87c-1.03.69-2.34 1.1-3.88 1.1-2.99 0-5.52-2.02-6.43-4.73H1.74v2.96A11.5 11.5 0 0 0 12 23.5z"/>
                            <path fill="#FBBC05" d="M5.57 14.21a6.9 6.9 0 0 1 0-4.42V6.83H1.74a11.5 11.5 0 0 0 0 10.34z"/>
                            <path fill="#EA4335" d="M12 5.06c1.69 0 3.2.58 4.39 1.72l3.29-3.29C17.7 1.64 15.1.5 12 .5A11.5 11.5 0 0 0 1.74 6.83l3.83 2.96C6.48 7.08 9.01 5.06 12 5.06z"/>
                        </svg>
                    </figcaption>
                </figure>
            @endforeach
        </div>
    </div>
</section>
