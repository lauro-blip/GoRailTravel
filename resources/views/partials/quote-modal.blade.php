{{-- One popup for every "Get quote" button. Season buttons switch it to the instant-quote survey. --}}
<div x-cloak x-show="quote" x-transition.opacity @keydown.escape.window="quote = false" class="fixed inset-0 z-[60] flex items-center justify-center overflow-y-auto bg-black/70 p-2 sm:p-3" role="dialog" aria-modal="true" aria-labelledby="quote-title">
    <div @click.outside="quote = false" class="relative w-full max-w-[640px] rounded-card bg-white p-3 sm:p-6">
        <button type="button" @click="quote = false" class="absolute right-3 top-3 p-2 text-navy" aria-label="Close"><x-icon name="close" class="size-6" /></button>
        <h2 id="quote-title" class="mb-2 px-7 text-center font-display text-base font-bold uppercase leading-tight text-navy sm:mb-3 sm:text-[22px]">Make your personalized tour unique to get the best price.</h2>
        <div x-show="kind === 'quote'"><x-enquiry-form form="quote" id="modal-quote" :context="$context ?? []" :only="['countries', 'nights', 'departure_date', 'travellers', 'message']" data-modal-form compact /></div>
        <div x-show="kind === 'instant'"><x-enquiry-form form="instant" id="modal-instant" :context="$context ?? []" :only="['season', 'travellers', 'departure_date', 'message']" data-modal-form compact /></div>
        <div x-show="kind === 'question'"><x-enquiry-form form="question" id="modal-question" :context="$context ?? []" data-modal-form compact submit="Send question" /></div>
    </div>
</div>
