@props(['dark' => false])
{{-- Dots for a phone swipe row; the row itself carries x-ref="track" inside the same x-data="swipe". --}}
<div class="swipe-dots -mt-1" x-show="count > 1" x-cloak>
    <template x-for="i in count" :key="i">
        <button type="button" class="grid size-6 place-items-center" @click="go(i - 1)" :aria-label="'Go to card ' + i" :aria-current="active === i - 1 ? 'true' : null">
            <span class="h-1.5 rounded-full transition-all" :class="active === i - 1 ? 'w-6 bg-orange' : 'w-3 {{ $dark ? "bg-white/40" : "bg-navy/25" }}'"></span>
        </button>
    </template>
</div>
