import Alpine from 'alpinejs';

const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

/** Visual editor for admin HTML fields. Keeps the original markup, with a Source switch for anything unusual. */
Alpine.data('wysiwyg', () => ({
    source: false,
    init() { this.$nextTick(() => this.pull(true)); },
    area() { return this.$refs.area; },
    box() { return this.$refs.src; },
    pull(force = false) {
        if (this.source || (!force && document.activeElement === this.area())) return;
        if (this.area().innerHTML !== this.box().value) this.area().innerHTML = this.box().value;
    },
    push() {
        const html = this.area().innerHTML.replace(/^(<p><br><\/p>|<br>)$/, '');
        if (this.box().value !== html) {
            this.box().value = html;
            this.box().dispatchEvent(new Event('input', { bubbles: true }));
        }
    },
    cmd(name, value = null) {
        this.area().focus();
        document.execCommand(name, false, value);
        this.push();
    },
    block(event) { if (event.target.value) this.cmd('formatBlock', event.target.value); event.target.value = ''; },
    link() {
        const url = window.prompt('Link address (https://…)');
        if (url) this.cmd('createLink', url);
    },
    paste(event) {
        // Paste as text so Word or web styles don't leak in.
        event.preventDefault();
        document.execCommand('insertText', false, event.clipboardData.getData('text/plain'));
    },
    toggleSource() {
        if (this.source) { this.source = false; this.$nextTick(() => this.pull(true)); }
        else { this.push(); this.source = true; }
    },
}));

/** Admin lists: tick rows, tick all on the page, and a bar of actions appears. */
Alpine.data('bulkSelect', () => ({
    sel: 0,
    boxes() { return [...this.$root.querySelectorAll('input[name="ids[]"]')]; },
    refresh() {
        const boxes = this.boxes();
        this.sel = boxes.filter((box) => box.checked).length;
        const all = this.$root.querySelector('[data-select-all]');
        if (all) {
            all.checked = boxes.length > 0 && this.sel === boxes.length;
            all.indeterminate = this.sel > 0 && this.sel < boxes.length;
        }
    },
    toggleAll(event) { this.boxes().forEach((box) => { box.checked = event.target.checked; }); this.refresh(); },
    clear() { this.boxes().forEach((box) => { box.checked = false; }); this.refresh(); },
    confirmAction(event) {
        const action = event.target.elements.action.value;
        if (action === 'delete' && !window.confirm(`Delete ${this.sel} selected? This cannot be undone.`)) event.preventDefault();
    },
}));

/** Arrow buttons for a scroll-snap row. Swiping and keyboard scrolling work without it. */
/** Dots under a phone swipe row: they follow the scroll position and jump to a card when tapped. */
Alpine.data('swipe', () => ({
    count: 0,
    active: 0,
    init() {
        this.$nextTick(() => { this.count = this.$refs.track.children.length; });
    },
    step() {
        const track = this.$refs.track;
        const first = track.firstElementChild;
        return first ? first.getBoundingClientRect().width + parseFloat(getComputedStyle(track).columnGap || 0) : 0;
    },
    sync() {
        const step = this.step();
        if (step) this.active = Math.min(this.count - 1, Math.round(this.$refs.track.scrollLeft / step));
    },
    go(index) {
        this.$refs.track.scrollTo({ left: index * this.step(), behavior: 'smooth' });
    },
}));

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
