{{-- The enquiry form is added in the forms phase. Until then this offers direct contact. --}}
<div x-cloak x-show="quote" x-transition.opacity @keydown.escape.window="quote = false" class="fixed inset-0 z-[60] grid place-items-center bg-black/70 p-4" role="dialog" aria-modal="true" aria-labelledby="quote-title">
    <div @click.outside="quote = false" class="relative w-full max-w-lg rounded-card bg-white p-8 text-center">
        <button type="button" @click="quote = false" class="absolute right-3 top-3 p-2 text-navy" aria-label="Close"><x-icon name="close" class="size-6" /></button>
        <h2 id="quote-title" class="font-display text-2xl font-bold uppercase text-navy">Make your personalized tour unique to get the best price.</h2>
        <p class="mt-4 text-muted">The online enquiry form is not available yet. Please contact our travel specialists.</p>
        <div class="mt-6 flex flex-col gap-3">
            @if ($phone)<a href="{{ $tel }}" class="btn-primary">Call {{ $phone }}</a>@endif
            @if ($settings['email'] ?? null)<a href="mailto:{{ $settings['email'] }}" class="btn-outline">Email us</a>@endif
        </div>
    </div>
</div>
