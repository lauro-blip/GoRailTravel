<section id="trending" class="scroll-mt-24 px-4 py-16 text-center md:py-24"
         x-data="{
             busy: false,
             async go(link) {
                 const box = this.$refs.box;
                 box.style.minHeight = box.offsetHeight + 'px';
                 this.busy = true;
                 try {
                     const response = await fetch(link.href + (link.href.includes('?') ? '&' : '?') + 'fragment=1', { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                     if (! response.ok) throw new Error('failed');
                     box.innerHTML = await response.text();
                     history.replaceState(null, '', link.href + '#trending');
                     if (this.$root.getBoundingClientRect().top < 0) this.$root.scrollIntoView({ behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
                 } catch (error) {
                     window.location.href = link.href;
                 } finally {
                     this.busy = false;
                     box.style.minHeight = '';
                 }
             },
         }">
    <p class="eyebrow">Rail Vacations</p>
    <h2 class="section-title mt-2">{!! \App\Support\Headline::html($content['trending']['title']) !!}</h2>
    <p class="section-text !max-w-[780px]">{{ $content['trending']['text'] }}</p>
    <div x-ref="box" class="mx-auto mt-12 max-w-[1220px] text-left transition-opacity duration-200 md:mt-16"
         :class="busy && 'pointer-events-none opacity-40'" :aria-busy="busy"
         @click="const link = $event.target.closest('a[data-page]'); if (link && ! $event.ctrlKey && ! $event.metaKey) { $event.preventDefault(); go(link); }">
        @include('home.trending-list')
    </div>
</section>
