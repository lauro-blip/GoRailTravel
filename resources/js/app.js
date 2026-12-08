import Alpine from 'alpinejs';

const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

/** Arrow buttons for a scroll-snap row. Swiping and keyboard scrolling work without it. */
Alpine.data('carousel', () => ({
    move(direction) {
        const track = this.$refs.track;
        const slide = track.firstElementChild;
        if (!slide) return;
        const step = slide.getBoundingClientRect().width + parseFloat(getComputedStyle(track).columnGap || 0);
        const end = track.scrollWidth - track.clientWidth;
        let left = track.scrollLeft + direction * step;
        if (direction > 0 && track.scrollLeft >= end - 2) left = 0;
        if (direction < 0 && track.scrollLeft <= 2) left = end;
        track.scrollTo({ left });
    },
}));

/** Cross-fading hero background. Stays on the first image if motion is reduced. */
Alpine.data('slideshow', (count) => ({
    current: 0,
    init() {
        if (count > 1 && !reducedMotion.matches) {
            setInterval(() => { this.current = (this.current + 1) % count; }, 6000);
        }
    },
}));

window.Alpine = Alpine;
Alpine.start();
