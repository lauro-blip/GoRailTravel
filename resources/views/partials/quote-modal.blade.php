{{-- One popup for every "Get quote" button. Season buttons switch it to the instant-quote survey. --}}
<div x-cloak x-show="quote" x-transition.opacity @keydown.escape.window="quote = false" class="fixed inset-0 z-[60] overflow-y-auto bg-black/70 p-4" role="dialog" aria-modal="true" aria-labelledby="quote-title">
    <div @click.outside="quote = false" class="relative mx-auto my-4 w-full max-w-2xl rounded-card bg-white p-5 sm:p-8">
        <button type="button" @click="quote = false" class="absolute right-3 top-3 p-2 text-navy" aria-label="Close"><x-icon name="close" class="size-6" /></button>
        <h2 id="quote-title" class="mb-5 px-6 text-center font-display text-2xl font-bold uppercase text-navy">Make your personalized tour unique to get the best price.</h2>
        <div x-show="kind === 'quote'"><x-enquiry-form form="quote" id="modal-quote" :context="$context ?? []" data-modal-form /></div>
        <div x-show="kind === 'instant'"><x-enquiry-form form="instant" id="modal-instant" :context="$context ?? []" data-modal-form /></div>
        <div x-show="kind === 'question'"><x-enquiry-form form="question" id="modal-question" :context="$context ?? []" data-modal-form submit="Send question" /></div>
    </div>
</div>
