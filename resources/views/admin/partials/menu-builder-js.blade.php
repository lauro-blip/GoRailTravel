@verbatim
<script>
function menuBuilder(cfg) {
    let seq = 0;
    const blank = () => ({ id: null, depth: 0, label: '', url: '', description: '', image: '', icon: '', layout: '', content: '', builder: { rows: [] }, panel_heading: '', panel_accent: '', panel_text: '', panel_image: '', new_tab: false, is_visible: true, badge_text: '', badge_color: 'orange', mobile_display: 'list' });
    const singular = { 'Pages': 'Page', 'Tour packages': 'Tour', 'Regions': 'Region', 'Countries': 'Country', 'Cities': 'City', 'Travel styles and collections': 'Style', 'Blog posts': 'Post' };
    const urlTypes = {};
    Object.entries(cfg.sources).forEach(([k, g]) => g.items.forEach((i) => { urlTypes[i.url] = g.label; }));
    return {
        items: cfg.items.map((i, n, all) => ({ ...i, uid: ++seq, open: false, folded: i.depth >= 1 && !!all[n + 1] && all[n + 1].depth > i.depth })),
        sources: cfg.sources, maxDepth: cfg.maxDepth, mega: cfg.mega, layouts: cfg.layouts,
        picked: {}, search: {}, openGroup: 'pages', custom: { label: '', url: 'https://' },
        dirty: false, dragUid: null, overUid: null, overPos: null, uploading: null, message: '',
        init() {
            window.addEventListener('beforeunload', (e) => { if (this.dirty) { e.preventDefault(); e.returnValue = ''; } });
            this.$watch('items', () => { this.dirty = true; }, { deep: true });
            this.$nextTick(() => { this.dirty = false; });
        },
        hasKids(i) { return !!this.items[i + 1] && this.items[i + 1].depth > this.items[i].depth; },
        hidden(i) {
            let d = this.items[i].depth;
            for (let j = i - 1; j >= 0 && d > 0; j--) {
                if (this.items[j].depth < d) { d = this.items[j].depth; if (this.items[j].folded) return true; }
            }
            return false;
        },
        foldAll(fold) { this.items.forEach((x, i) => { x.folded = fold && x.depth >= 1 && this.hasKids(i); }); },
        get count() { return this.items.length; },
        typeOf(item) {
            if (!item.url) return 'Heading';
            return urlTypes[item.url] ? singular[urlTypes[item.url]] : (item.url.startsWith('/') ? 'Page' : 'Custom Link');
        },
        isMega(item) { return item.depth === 0 && this.mega && item.layout && item.layout !== 'dropdown'; },
        visible(group, item) {
            const q = (this.search[group] || '').toLowerCase();
            return !q || item.label.toLowerCase().includes(q) || item.url.toLowerCase().includes(q);
        },
        tick(group, all) {
            const list = this.sources[group].items.filter((i) => this.visible(group, i)).map((i) => i.url);
            this.picked[group] = all ? list : [];
        },
        addPicked(group) {
            const urls = this.picked[group] || [];
            this.sources[group].items.filter((i) => urls.includes(i.url)).forEach((i) => this.push({ label: i.label, url: i.url }));
            this.picked[group] = [];
        },
        addCustom() {
            if (!this.custom.label.trim()) { this.message = 'Give the link a label first.'; return; }
            this.push({ label: this.custom.label.trim(), url: this.custom.url.trim() === 'https://' ? '' : this.custom.url.trim() });
            this.custom = { label: '', url: 'https://' };
            this.message = '';
        },
        push(data) {
            this.items.push({ ...blank(), ...data, uid: ++seq, open: true, depth: 0, folded: false });
        },
        end(i) {
            let j = i + 1;
            while (j < this.items.length && this.items[j].depth > this.items[i].depth) j++;
            return j;
        },
        move(i, dir) {
            const d = this.items[i].depth;
            const e = this.end(i);
            if (dir < 0) {
                let j = i - 1;
                while (j >= 0 && this.items[j].depth > d) j--;
                if (j < 0 || this.items[j].depth < d) return;
                this.items.splice(j, 0, ...this.items.splice(i, e - i));
            } else {
                if (e >= this.items.length || this.items[e].depth !== d) return;
                const next = this.end(e);
                const block = this.items.splice(i, e - i);
                this.items.splice(next - block.length, 0, ...block);
            }
        },
        canIndent(i) {
            if (i === 0 || this.items[i].depth > this.items[i - 1].depth) return false;
            const e = this.end(i);
            const deepest = Math.max(...this.items.slice(i, e).map((x) => x.depth));
            return deepest + 1 <= this.maxDepth;
        },
        indent(i) { if (this.canIndent(i)) this.items.slice(i, this.end(i)).forEach((x) => x.depth++); },
        outdent(i) { if (this.items[i].depth > 0) this.items.slice(i, this.end(i)).forEach((x) => x.depth--); },
        remove(i) {
            if (!confirm('Remove "' + this.items[i].label + '" from the menu? Its sub items move up one level.')) return;
            const e = this.end(i);
            this.items.slice(i + 1, e).forEach((x) => x.depth--);
            this.items.splice(i, 1);
        },
        /* ---------- Mega menu page builder ---------- */
        bld: null,
        widgetTypes: [
            { type: 'heading', label: 'Heading', hint: 'A title line' },
            { type: 'text', label: 'Text', hint: 'Paragraphs, lists, links' },
            { type: 'image', label: 'Image', hint: 'Picture with optional link' },
            { type: 'links', label: 'Link list', hint: 'A titled list of links' },
            { type: 'card', label: 'Card', hint: 'Picture, title, text, link' },
            { type: 'promo', label: 'Promo banner', hint: 'Picture with text on top' },
            { type: 'tours', label: 'Tour cards', hint: 'Pick up to 4 tours' },
            { type: 'button', label: 'Button', hint: 'A call to action' },
            { type: 'divider', label: 'Divider', hint: 'A thin line' },
            { type: 'spacer', label: 'Spacer', hint: 'Empty space' },
        ],
        rowPresets: [[12], [6, 6], [4, 4, 4], [3, 3, 3, 3], [4, 8], [8, 4], [3, 6, 3]],
        bUid() { return ++seq; },
        defaults(type) {
            return ({
                heading: { text: 'New heading', size: 'md', color: 'white', align: 'left', url: '' },
                text: { html: '<p>Write something helpful here.</p>', align: 'left' },
                image: { src: '', alt: '', url: '', ratio: '16/9', rounded: true },
                button: { label: 'Learn more', url: '', style: 'solid', align: 'left' },
                links: { title: 'Popular links', source: 'manual', items: [{ label: 'Link one', url: '', description: '' }], all_label: '', all_url: '' },
                card: { image: '', title: 'Card title', text: '', url: '', cta: 'Discover' },
                promo: { image: '', heading: 'Promo heading', text: '', label: 'Explore', url: '', height: 'md' },
                tours: { title: 'Featured tours', ids: [] },
                divider: {},
                spacer: { size: 'md' },
            })[type];
        },
        wrapRows(rows) {
            return (rows || []).map((r) => ({ _uid: this.bUid(), cols: (r.cols || []).map((c) => ({ _uid: this.bUid(), span: c.span, widgets: (c.widgets || []).map((w) => ({ ...JSON.parse(JSON.stringify(w)), _uid: this.bUid() })) })) }));
        },
        openBuilder(item) {
            const rows = this.wrapRows((item.builder && item.builder.rows) || []);
            this.bld = { item, rows, tab: 'widgets', kind: null, sel: null, target: null, dragNew: null, dragMove: null, over: null, dirty: false };
            if (!rows.length) this.addRow([12]);
            this.$nextTick(() => this.$refs.bdialog && this.$refs.bdialog.focus());
        },
        closeBuilder(apply) {
            if (apply) {
                this.bld.item.builder = { rows: JSON.parse(JSON.stringify(this.bld.rows)) };
                this.bld.item.layout = 'builder';
                this.message = 'Mega menu content applied. Press Save Menu to publish it.';
            } else if (this.bld.dirty && !confirm('Discard your changes to this mega menu?')) {
                return;
            }
            this.bld = null;
        },
        loc(uid) {
            if (!this.bld) return null;
            for (const [r, row] of this.bld.rows.entries()) {
                if (row._uid === uid) return { r, row };
                for (const [c, col] of row.cols.entries()) {
                    if (col._uid === uid) return { r, c, row, col };
                    for (const [w, widget] of col.widgets.entries()) if (widget._uid === uid) return { r, c, w, row, col, widget };
                }
            }
            return null;
        },
        get selW() { const l = this.bld && this.bld.kind === 'widget' ? this.loc(this.bld.sel) : null; return l ? l.widget : null; },
        get selR() { const l = this.bld && this.bld.kind === 'row' ? this.loc(this.bld.sel) : null; return l ? l.row : null; },
        selectB(kind, uid, tab = 'settings') { this.bld.kind = kind; this.bld.sel = uid; this.bld.tab = tab; },
        addRow(spans, at = null) {
            const row = { _uid: this.bUid(), cols: spans.map((span) => ({ _uid: this.bUid(), span, widgets: [] })) };
            at === null ? this.bld.rows.push(row) : this.bld.rows.splice(at, 0, row);
            this.bld.target = row.cols[0]._uid; this.bld.dirty = true;
            return row;
        },
        setSpans(row, spans) {
            const cols = row.cols;
            while (cols.length > spans.length) { const gone = cols.pop(); cols[cols.length - 1].widgets.push(...gone.widgets); }
            while (cols.length < spans.length) cols.push({ _uid: this.bUid(), span: 12, widgets: [] });
            cols.forEach((c, i) => { c.span = spans[i]; });
            this.bld.dirty = true;
        },
        addWidget(type, colUid = null, beforeUid = null) {
            let col = this.loc(colUid || this.bld.target);
            if (!col || !col.col) {
                const last = this.bld.rows[this.bld.rows.length - 1] || this.addRow([12]);
                col = { col: last.cols[last.cols.length - 1] };
            }
            const widget = { type, ...this.defaults(type), _uid: this.bUid() };
            const idx = beforeUid ? col.col.widgets.findIndex((w) => w._uid === beforeUid) : -1;
            idx >= 0 ? col.col.widgets.splice(idx, 0, widget) : col.col.widgets.push(widget);
            this.bld.target = col.col._uid; this.bld.dirty = true;
            this.selectB('widget', widget._uid);
        },
        moveW(uid, dir) {
            const l = this.loc(uid); if (!l) return;
            const to = l.w + dir; const list = l.col.widgets;
            if (to < 0 || to >= list.length) return;
            list.splice(to, 0, list.splice(l.w, 1)[0]); this.bld.dirty = true;
        },
        dupW(uid) {
            const l = this.loc(uid); if (!l) return;
            const copy = { ...JSON.parse(JSON.stringify(l.widget)), _uid: this.bUid() };
            l.col.widgets.splice(l.w + 1, 0, copy); this.bld.dirty = true; this.selectB('widget', copy._uid);
        },
        delW(uid) { const l = this.loc(uid); if (!l) return; l.col.widgets.splice(l.w, 1); this.bld.kind = null; this.bld.sel = null; this.bld.dirty = true; },
        moveRow(uid, dir) {
            const l = this.loc(uid); if (!l) return; const to = l.r + dir;
            if (to < 0 || to >= this.bld.rows.length) return;
            this.bld.rows.splice(to, 0, this.bld.rows.splice(l.r, 1)[0]); this.bld.dirty = true;
        },
        dupRow(uid) {
            const l = this.loc(uid); if (!l) return;
            const [copy] = this.wrapRows([JSON.parse(JSON.stringify(l.row))]);
            this.bld.rows.splice(l.r + 1, 0, copy); this.bld.dirty = true;
        },
        delRow(uid) {
            if (!confirm('Delete this row and everything in it?')) return;
            const l = this.loc(uid); if (!l) return; this.bld.rows.splice(l.r, 1); this.bld.kind = null; this.bld.sel = null; this.bld.dirty = true;
        },
        bDragNew(type, e) { this.bld.dragNew = type; this.bld.dragMove = null; e.dataTransfer.effectAllowed = 'copy'; e.dataTransfer.setData('text/plain', type); },
        bDragMove(uid, e) { this.bld.dragMove = uid; this.bld.dragNew = null; e.dataTransfer.effectAllowed = 'move'; e.dataTransfer.setData('text/plain', String(uid)); },
        bDragEnd() { if (this.bld) { this.bld.dragNew = this.bld.dragMove = this.bld.over = null; } },
        bOver(uid, e) { if (this.bld.dragNew || this.bld.dragMove) { e.preventDefault(); this.bld.over = uid; } },
        bDrop(colUid, beforeUid, e) {
            e.preventDefault(); e.stopPropagation();
            const b = this.bld;
            if (b.dragNew) { this.addWidget(b.dragNew, colUid, beforeUid); }
            else if (b.dragMove) {
                const from = this.loc(b.dragMove); const to = this.loc(colUid);
                if (from && to && b.dragMove !== beforeUid) {
                    const [w] = from.col.widgets.splice(from.w, 1);
                    const idx = beforeUid ? to.col.widgets.findIndex((x) => x._uid === beforeUid) : -1;
                    idx >= 0 ? to.col.widgets.splice(idx, 0, w) : to.col.widgets.push(w);
                    b.dirty = true;
                }
            }
            this.bDragEnd();
        },
        tourName(id) { const f = this.sources.packages.items.find((p) => p.id === id); return f ? f.label : 'Tour #' + id; },
        toggleTour(w, id) {
            const i = w.ids.indexOf(id);
            if (i >= 0) w.ids.splice(i, 1); else if (w.ids.length < 4) w.ids.push(id);
            this.bld.dirty = true;
        },
        childLinks(item) {
            const i = this.items.findIndex((x) => x.uid === item.uid);
            return i < 0 ? [] : this.items.slice(i + 1, this.end(i)).filter((x) => x.depth === item.depth + 1);
        },
        modalItem: null, modalTab: 'content', modalView: 'main', snapshot: '',
        openMega(item, tab = 'content') {
            this.snapshot = JSON.stringify(item);
            this.modalItem = item; this.modalTab = tab; this.modalView = 'main';
            this.$nextTick(() => this.$refs.dialog && this.$refs.dialog.focus());
        },
        cancelMega() {
            if (this.modalItem && this.snapshot) Object.assign(this.modalItem, JSON.parse(this.snapshot));
            this.modalItem = null;
        },
        saveMega() {
            if (this.modalItem && !this.modalItem.label.trim()) { this.message = 'Every item needs a navigation label.'; return; }
            this.modalItem = null;
            this.message = 'Mega menu settings applied. Press Save Menu to publish them.';
        },
        childCount(item) {
            const i = this.items.findIndex((x) => x.uid === item.uid);
            return i < 0 ? 0 : this.items.slice(i + 1, this.end(i)).filter((x) => x.depth === item.depth + 1).length;
        },
        showChildren(item) {
            const i = this.items.findIndex((x) => x.uid === item.uid);
            this.modalItem = null;
            if (i >= 0) { item.open = false; item.folded = false; this.items.slice(i + 1, this.end(i)).forEach((x) => { if (x.depth === item.depth + 1) x.folded = true; }); }
        },
        toggleMega(item, on) {
            item.layout = on ? (item.layout && item.layout !== 'dropdown' ? item.layout : 'cards') : '';
            if (!on) item.mobile_display = 'list';
        },
        dragStart(item, e) { this.dragUid = item.uid; e.dataTransfer.effectAllowed = 'move'; e.dataTransfer.setData('text/plain', String(item.uid)); },
        dragOver(item, e) {
            if (this.dragUid === null) return;
            e.preventDefault();
            const r = e.currentTarget.getBoundingClientRect();
            this.overUid = item.uid;
            this.overPos = e.clientY < r.top + r.height / 2 ? 'before' : 'after';
        },
        dragEnd() { this.dragUid = this.overUid = this.overPos = null; },
        drop(target, e) {
            e.preventDefault();
            const from = this.items.findIndex((x) => x.uid === this.dragUid);
            const to = this.items.findIndex((x) => x.uid === target.uid);
            const pos = this.overPos;
            this.dragEnd();
            if (from < 0 || to < 0) return;
            const fromEnd = this.end(from);
            if (to >= from && to < fromEnd) return; // cannot drop onto itself
            let at = pos === 'before' ? to : this.end(to);
            const depth = this.items[to].depth;
            const block = this.items.splice(from, fromEnd - from);
            if (at > from) at -= block.length;
            const shift = depth - block[0].depth;
            block.forEach((x) => { x.depth = Math.min(this.maxDepth, Math.max(0, x.depth + shift)); });
            this.items.splice(at, 0, ...block);
        },
        async upload(item, field, e) {
            const file = e.target.files[0];
            if (!file) return;
            this.uploading = (item.uid || item._uid) + field;
            const body = new FormData();
            body.append('file', file);
            try {
                const res = await fetch(cfg.uploadUrl, { method: 'POST', body, headers: { 'X-CSRF-TOKEN': cfg.csrf, 'Accept': 'application/json' } });
                const json = await res.json();
                if (!res.ok) throw new Error(json.message || 'Upload failed');
                item[field] = json.path;
            } catch (err) {
                this.message = err.message;
            }
            this.uploading = null;
            e.target.value = '';
        },
        submit(e) {
            if (this.items.some((x) => !x.label.trim())) { e.preventDefault(); this.message = 'Every item needs a navigation label.'; return; }
            this.dirty = false;
            this.$refs.payload.value = JSON.stringify(this.items.map(({ uid, open, folded, ...rest }) => rest));
        },
    };
}
</script>
@endverbatim
