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

/** The quote popup: which form it shows, and which tour or season it was opened for. */
Alpine.data('quoteModal', (reopen) => ({
    quote: Boolean(reopen),
    kind: reopen || 'quote',
    open(detail) {
        const options = detail || {};
        this.kind = options.season ? 'instant' : (options.kind || 'quote');
        this.quote = true;
        this.$nextTick(() => {
            document.querySelectorAll('form[data-modal-form]').forEach((form) => {
                const field = (name) => form.querySelector(`[name="${name}"]`);
                // Only a tour card pre-fills the form; any other button gives a blank one.
                const set = (name, value) => { const el = field(name); if (el) el.value = value ?? el.defaultValue ?? ''; };
                form.querySelector('[data-context="package_id"]').value = options.package || '';
                set('message', options.title ? `I would like a quote for ${options.title}.` : null);
                set('nights', options.nights ? String(options.nights) : null);
                set('countries', options.country || null);
                const season = field('season');
                if (season) season.value = options.season || season.defaultValue || '';
            });
            document.querySelector(`#modal-${this.kind} input[name="first_name"]`)?.focus();
        });
    },
}));

/** reCAPTCHA is loaded only when a form first comes into view, then drawn into each one. */
let captchaReady;
function loadCaptcha() {
    captchaReady ??= new Promise((resolve, reject) => {
        window.grtCaptchaLoaded = () => resolve(window.grecaptcha);
        const script = document.createElement('script');
        script.src = 'https://www.google.com/recaptcha/api.js?onload=grtCaptchaLoaded&render=explicit';
        script.async = true;
        script.onerror = reject;
        document.head.appendChild(script);
    });
    return captchaReady;
}

Alpine.directive('captcha', (el, directive, { cleanup }) => {
    const observer = new IntersectionObserver((entries) => {
        if (!entries.some((entry) => entry.isIntersecting)) return;
        observer.disconnect();
        loadCaptcha()
            .then((grecaptcha) => grecaptcha.render(el, { sitekey: el.dataset.sitekey, size: window.innerWidth < 380 ? 'compact' : 'normal' }))
            .catch(() => { el.textContent = 'The security check could not load. Please call or email us instead.'; });
    });
    observer.observe(el);
    cleanup(() => observer.disconnect());
});

window.Alpine = Alpine;
Alpine.start();
