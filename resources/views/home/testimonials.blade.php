<section class="bg-[#f9f8f4] px-4 py-20 text-center">
    <p class="eyebrow">&#9670;&ensp;Testimonials&ensp;&#9670;</p>
    <h2 class="section-title mt-2 !text-navy-soft">What Our Customers Are Saying</h2>
    <div class="relative mx-auto mt-8 max-w-[1360px] text-left" x-data="carousel">
        <div class="track" x-ref="track">
            @foreach ($testimonials as $testimonial)
                <figure class="slide border-y-2 border-dashed border-white bg-navy p-7 font-display text-white">
                    <blockquote class="text-lg">&ldquo;{{ $testimonial->body }}&rdquo;</blockquote>
                    <figcaption class="mt-6 border-t border-dashed border-white/40 pt-5">
                        <span class="block text-xl">{{ $testimonial->author }}</span>
                        <span class="text-sm">{{ $testimonial->review_date }}</span>
                    </figcaption>
                </figure>
            @endforeach
        </div>
    </div>
</section>
