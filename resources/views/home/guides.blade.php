<section class="bg-navy px-4 py-16 text-white">
    <div class="mx-auto grid max-w-[1360px] items-center gap-8 lg:grid-cols-2">
        <div class="text-center lg:text-left">
            <h2 class="font-display text-4xl font-bold leading-tight md:text-5xl">Download<br><span class="text-orange">Free</span> Guides</h2>
            <p class="mx-auto mt-5 max-w-lg font-display text-xl leading-8 lg:mx-0">{{ $content['guides']['text'] }}</p>
            <button type="button" @click="$dispatch('open-quote')" class="btn-primary mt-8 !px-14 !py-3 text-xl">Get Now</button>
        </div>
        <x-img :src="$content['guides']['image']" alt="Go Rail Travel trip planning guides" class="mx-auto h-auto w-full max-w-[740px]" />
    </div>
</section>
