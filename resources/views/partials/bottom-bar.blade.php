<div x-data="{ shown: false }" x-init="shown = scrollY > 400" @scroll.window.passive="shown = scrollY > 400"
     class="fixed inset-x-0 bottom-0 z-30 border-t border-black/5 bg-white shadow-[0_-4px_16px_rgb(0_0_0/0.08)] transition duration-500 ease-out motion-reduce:transition-none"
     :class="shown ? 'translate-y-0 opacity-100' : 'pointer-events-none translate-y-full opacity-0'" :inert="! shown">
    <div class="mx-auto flex max-w-[1140px] items-center justify-between gap-3 px-4 py-2.5">
        <p class="hidden text-[22px] text-blue lg:block">Consult with our Travel Specialists at</p>
        @if ($phone)
            <a href="{{ $tel }}" class="flex items-center gap-3 text-lg text-navy sm:text-[28px]"><x-icon name="phone" />{{ $phone }}</a>
        @endif
        <button type="button" @click="$dispatch('open-quote')" class="flex items-center gap-2 rounded-button bg-[#e65f05] px-5 py-3 font-medium uppercase text-white sm:px-14 sm:text-xl">Get quote <x-icon name="arrow-right" /></button>
    </div>
</div>
