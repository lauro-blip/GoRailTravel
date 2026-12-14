{{-- Full-screen mega menu page builder: add rows and drop widgets into columns. Lives inside the menuBuilder scope. --}}
<div x-cloak x-show="bld" class="fixed inset-0 z-[70] bg-black/60 p-3 sm:p-5" @keydown.escape.window="bld && closeBuilder(false)">
    <div x-ref="bdialog" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="bld-title" class="flex h-full flex-col overflow-hidden rounded-2xl bg-white shadow-2xl focus:outline-none" @keydown.enter="if ($event.target.tagName === 'INPUT') $event.preventDefault()">
        <template x-if="bld">
            <div class="flex min-h-0 flex-1 flex-col">
                {{-- Top bar --}}
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-black/10 px-5 py-3">
                    <div>
                        <h2 id="bld-title" class="text-base font-bold text-navy">Mega menu builder</h2>
                        <p class="text-xs text-muted">Editing “<span x-text="bld.item.label"></span>”. Click a widget to edit it, drag widgets between columns.</p>
                    </div>
                    <div class="flex gap-2">
                        <button type="button" class="adm-btn-light" @click="closeBuilder(false)">Cancel</button>
                        <button type="button" class="adm-btn" @click="closeBuilder(true)">Apply to menu</button>
                    </div>
                </div>

                <div class="grid min-h-0 flex-1 lg:grid-cols-[19rem_minmax(0,1fr)]">
                    {{-- Side panel --}}
                    <aside class="flex min-h-0 flex-col border-b border-black/10 bg-gray-50 lg:border-b-0 lg:border-r">
                        <div class="flex border-b border-black/10" role="tablist">
                            <button type="button" role="tab" :aria-selected="bld.tab === 'widgets'" class="flex-1 border-b-2 px-3 py-2.5 text-sm font-semibold" :class="bld.tab === 'widgets' ? 'border-navy text-navy' : 'border-transparent text-muted'" @click="bld.tab = 'widgets'">Widgets</button>
                            <button type="button" role="tab" :aria-selected="bld.tab === 'settings'" class="flex-1 border-b-2 px-3 py-2.5 text-sm font-semibold" :class="bld.tab === 'settings' ? 'border-navy text-navy' : 'border-transparent text-muted'" @click="bld.tab = 'settings'">Settings</button>
                        </div>

                        <div class="min-h-0 flex-1 overflow-y-auto p-4">
                            {{-- Widgets palette --}}
                            <div x-show="bld.tab === 'widgets'" class="space-y-3">
                                <p class="text-xs text-muted">Click a widget to add it to the highlighted column, or drag it onto a column.</p>
                                <div class="grid grid-cols-2 gap-2">
                                    <template x-for="t in widgetTypes" :key="t.type">
                                        <button type="button" draggable="true" class="rounded-lg border border-black/15 bg-white p-3 text-left hover:border-blue hover:shadow" @click="addWidget(t.type)" @dragstart="bDragNew(t.type, $event)" @dragend="bDragEnd()">
                                            <span class="block text-sm font-bold text-navy" x-text="t.label"></span>
                                            <span class="block text-[11px] leading-tight text-muted" x-text="t.hint"></span>
                                        </button>
                                    </template>
                                </div>
                            </div>

                            {{-- Settings --}}
                            <div x-show="bld.tab === 'settings'" x-cloak class="space-y-4">
                                <p x-show="!selW && !selR" class="text-sm text-muted">Select a widget or a row on the canvas to edit its settings.</p>

                                <template x-if="selR">
                                    <div class="space-y-3">
                                        <p class="text-sm font-bold text-navy">Row layout</p>
                                        <div class="grid grid-cols-2 gap-2">
                                            <template x-for="p in rowPresets" :key="p.join('-')">
                                                <button type="button" class="flex h-9 gap-0.5 rounded border border-black/15 bg-white p-1 hover:border-blue" :class="JSON.stringify(selR.cols.map((c) => c.span)) === JSON.stringify(p) && 'border-blue ring-2 ring-blue/20'" :aria-label="'Columns ' + p.join(' + ')" @click="setSpans(selR, p)">
                                                    <template x-for="(n, i) in p" :key="i"><span class="rounded-sm bg-navy/30" :style="`flex:${n}`"></span></template>
                                                </button>
                                            </template>
                                        </div>
                                    </div>
                                </template>

                                <template x-if="selW">
                                    <div class="space-y-3" :key="selW._uid">
                                        <p class="text-sm font-bold text-navy" x-text="widgetTypes.find((t) => t.type === selW.type).label + ' settings'"></p>

                                        <template x-if="selW.type === 'heading'"><div class="space-y-3">
                                            <label class="adm-label">Text<input class="adm-input" maxlength="120" x-model="selW.text"></label>
                                            <label class="adm-label">Size<select class="adm-input" x-model="selW.size"><option value="sm">Small</option><option value="md">Medium</option><option value="lg">Large</option></select></label>
                                            <label class="adm-label">Colour<select class="adm-input" x-model="selW.color"><option value="white">White</option><option value="orange">Orange</option></select></label>
                                            <label class="adm-label">Alignment<select class="adm-input" x-model="selW.align"><option value="left">Left</option><option value="center">Centre</option></select></label>
                                            <label class="adm-label">Link (optional)<input class="adm-input" x-model="selW.url" placeholder="/page/ or https://…"></label>
                                        </div></template>

                                        <template x-if="selW.type === 'text'"><div class="space-y-3">
                                            <div class="adm-label">Content
                                                @include('admin.resource.partials.editor', ['model' => 'selW.html', 'inputBind' => 'null', 'rows' => 8, 'label' => 'Text widget content'])
                                            </div>
                                            <label class="adm-label">Alignment<select class="adm-input" x-model="selW.align"><option value="left">Left</option><option value="center">Centre</option></select></label>
                                        </div></template>

                                        <template x-if="selW.type === 'image'"><div class="space-y-3">
                                            <label class="adm-label">Picture<input class="adm-input" x-model="selW.src" placeholder="/storage/… or https://…"></label>
                                            <label class="inline-block text-xs font-semibold text-blue underline">Upload <input type="file" accept="image/*" class="sr-only" @change="upload(selW, 'src', $event)"></label>
                                            <label class="adm-label">Alt text (describe the picture)<input class="adm-input" maxlength="150" x-model="selW.alt"></label>
                                            <label class="adm-label">Link (optional)<input class="adm-input" x-model="selW.url"></label>
                                            <label class="adm-label">Shape<select class="adm-input" x-model="selW.ratio"><option value="16/9">Wide 16:9</option><option value="4/3">4:3</option><option value="1/1">Square</option><option value="auto">Original</option></select></label>
                                            <label class="flex items-center gap-2 text-sm font-semibold text-navy"><input type="checkbox" x-model="selW.rounded"> Rounded corners</label>
                                        </div></template>

                                        <template x-if="selW.type === 'button'"><div class="space-y-3">
                                            <label class="adm-label">Label<input class="adm-input" maxlength="60" x-model="selW.label"></label>
                                            <label class="adm-label">Link<input class="adm-input" x-model="selW.url" placeholder="/page/ or https://…"></label>
                                            <label class="adm-label">Style<select class="adm-input" x-model="selW.style"><option value="solid">Solid</option><option value="outline">Outline</option></select></label>
                                            <label class="adm-label">Alignment<select class="adm-input" x-model="selW.align"><option value="left">Left</option><option value="center">Centre</option></select></label>
                                        </div></template>

                                        <template x-if="selW.type === 'links'"><div class="space-y-3">
                                            <label class="adm-label">Title<input class="adm-input" maxlength="80" x-model="selW.title"></label>
                                            <label class="adm-label">Links come from
                                                <select class="adm-input" x-model="selW.source"><option value="manual">The list below</option><option value="children">This item's sub items (Menu structure)</option></select>
                                            </label>
                                            <div x-show="selW.source === 'manual'" class="space-y-2">
                                                <template x-for="(link, i) in selW.items" :key="i">
                                                    <div class="space-y-1 rounded-lg border border-black/15 bg-white p-2">
                                                        <input class="adm-input !mt-0" placeholder="Label" aria-label="Link label" x-model="link.label">
                                                        <input class="adm-input" placeholder="/page/ or https://…" aria-label="Link address" x-model="link.url">
                                                        <input class="adm-input" placeholder="Short description (optional)" aria-label="Link description" x-model="link.description">
                                                        <button type="button" class="text-xs font-semibold text-red-700 underline" @click="selW.items.splice(i, 1)">Remove link</button>
                                                    </div>
                                                </template>
                                                <button type="button" class="adm-btn-light" x-show="selW.items.length < 14" @click="selW.items.push({ label: '', url: '', description: '' })">Add link</button>
                                            </div>
                                            <p x-show="selW.source === 'children'" class="text-xs text-muted">Shows the <span x-text="childLinks(bld.item).length"></span> sub items you have under this menu item.</p>
                                            <label class="adm-label">“View all” label (optional)<input class="adm-input" maxlength="60" x-model="selW.all_label"></label>
                                            <label class="adm-label">“View all” link<input class="adm-input" x-model="selW.all_url"></label>
                                        </div></template>

                                        <template x-if="selW.type === 'card'"><div class="space-y-3">
                                            <label class="adm-label">Picture<input class="adm-input" x-model="selW.image" placeholder="/storage/… or https://…"></label>
                                            <label class="inline-block text-xs font-semibold text-blue underline">Upload <input type="file" accept="image/*" class="sr-only" @change="upload(selW, 'image', $event)"></label>
                                            <label class="adm-label">Title<input class="adm-input" maxlength="100" x-model="selW.title"></label>
                                            <label class="adm-label">Text<textarea class="adm-input" rows="3" maxlength="220" x-model="selW.text"></textarea></label>
                                            <label class="adm-label">Link<input class="adm-input" x-model="selW.url"></label>
                                            <label class="adm-label">Link label<input class="adm-input" maxlength="40" x-model="selW.cta"></label>
                                        </div></template>

                                        <template x-if="selW.type === 'promo'"><div class="space-y-3">
                                            <label class="adm-label">Background picture<input class="adm-input" x-model="selW.image" placeholder="/storage/… or https://…"></label>
                                            <label class="inline-block text-xs font-semibold text-blue underline">Upload <input type="file" accept="image/*" class="sr-only" @change="upload(selW, 'image', $event)"></label>
                                            <label class="adm-label">Heading<input class="adm-input" maxlength="100" x-model="selW.heading"></label>
                                            <label class="adm-label">Text<textarea class="adm-input" rows="2" maxlength="220" x-model="selW.text"></textarea></label>
                                            <label class="adm-label">Button label<input class="adm-input" maxlength="60" x-model="selW.label"></label>
                                            <label class="adm-label">Button link<input class="adm-input" x-model="selW.url"></label>
                                            <label class="adm-label">Height<select class="adm-input" x-model="selW.height"><option value="sm">Short</option><option value="md">Medium</option><option value="lg">Tall</option></select></label>
                                        </div></template>

                                        <template x-if="selW.type === 'tours'"><div class="space-y-3">
                                            <label class="adm-label">Title<input class="adm-input" maxlength="80" x-model="selW.title"></label>
                                            <p class="text-sm font-semibold text-navy">Pick up to 4 tours (<span x-text="selW.ids.length"></span> chosen)</p>
                                            <input type="search" class="adm-input !mt-0" placeholder="Search tours…" aria-label="Search tours" x-model="search.__tours">
                                            <div class="max-h-56 space-y-1 overflow-y-auto rounded border border-black/10 bg-white p-2">
                                                <template x-for="p in sources.packages.items.filter((p) => !search.__tours || p.label.toLowerCase().includes(search.__tours.toLowerCase()))" :key="p.id">
                                                    <label class="flex items-start gap-2 text-sm"><input type="checkbox" class="mt-0.5" :checked="selW.ids.includes(p.id)" :disabled="!selW.ids.includes(p.id) && selW.ids.length >= 4" @change="toggleTour(selW, p.id)"> <span x-text="p.label"></span></label>
                                                </template>
                                            </div>
                                        </div></template>

                                        <template x-if="selW.type === 'spacer'"><label class="adm-label">Size<select class="adm-input" x-model="selW.size"><option value="sm">Small</option><option value="md">Medium</option><option value="lg">Large</option></select></label></template>
                                        <p x-show="selW.type === 'divider'" class="text-sm text-muted">A thin line between widgets. Nothing to set.</p>

                                        <div class="flex flex-wrap gap-2 border-t border-black/10 pt-3">
                                            <button type="button" class="adm-btn-light" @click="moveW(selW._uid, -1)">Move up</button>
                                            <button type="button" class="adm-btn-light" @click="moveW(selW._uid, 1)">Move down</button>
                                            <button type="button" class="adm-btn-light" @click="dupW(selW._uid)">Duplicate</button>
                                            <button type="button" class="adm-btn-light text-red-700" @click="delW(selW._uid)">Delete</button>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </aside>

                    {{-- Canvas --}}
                    <div class="min-h-0 overflow-y-auto bg-gray-200 p-4 sm:p-6">
                        <div class="mx-auto max-w-[1100px] rounded-xl bg-navy p-5 text-white shadow-lg">
                            <template x-for="(row, ri) in bld.rows" :key="row._uid">
                                <div class="mb-4 rounded-lg border border-dashed p-2 last:mb-0" :class="bld.kind === 'row' && bld.sel === row._uid ? 'border-orange' : 'border-white/25 hover:border-white/60'">
                                    <div class="mb-2 flex flex-wrap items-center gap-1.5 text-[11px]">
                                        <button type="button" class="rounded bg-white/15 px-2 py-1 font-bold hover:bg-white/25" @click="selectB('row', row._uid)">Row <span x-text="ri + 1"></span> · layout</button>
                                        <button type="button" class="rounded bg-white/10 px-2 py-1 hover:bg-white/25" @click="moveRow(row._uid, -1)" aria-label="Move row up">↑</button>
                                        <button type="button" class="rounded bg-white/10 px-2 py-1 hover:bg-white/25" @click="moveRow(row._uid, 1)" aria-label="Move row down">↓</button>
                                        <button type="button" class="rounded bg-white/10 px-2 py-1 hover:bg-white/25" @click="dupRow(row._uid)">Duplicate</button>
                                        <button type="button" class="rounded bg-white/10 px-2 py-1 text-red-300 hover:bg-white/25" @click="delRow(row._uid)">Delete</button>
                                    </div>
                                    <div class="grid grid-cols-12 gap-3">
                                        <template x-for="col in row.cols" :key="col._uid">
                                            <div class="min-h-24 min-w-0 space-y-2 rounded-md border p-2 transition" :style="`grid-column: span ${col.span} / span ${col.span}`"
                                                 :class="[bld.target === col._uid ? 'border-blue bg-blue/10' : 'border-white/20', bld.over === col._uid && 'ring-2 ring-orange']"
                                                 @click.self="bld.target = col._uid" @dragover="bOver(col._uid, $event)" @dragleave="bld.over === col._uid && (bld.over = null)" @drop="bDrop(col._uid, null, $event)">
                                                <template x-for="w in col.widgets" :key="w._uid">
                                                    <div class="relative cursor-pointer rounded border p-2 text-left" draggable="true"
                                                         :class="bld.kind === 'widget' && bld.sel === w._uid ? 'border-orange bg-white/10' : 'border-transparent hover:border-white/40'"
                                                         @click.stop="bld.target = col._uid; selectB('widget', w._uid)" @dragstart.stop="bDragMove(w._uid, $event)" @dragend="bDragEnd()" @dragover="bOver(col._uid, $event)" @drop="bDrop(col._uid, w._uid, $event)">
                                                        <p x-show="w.type === 'heading'" class="font-display font-bold" :class="[{ sm: 'text-base', md: 'text-xl', lg: 'text-3xl' }[w.size], w.color === 'orange' ? 'text-orange' : 'text-white', w.align === 'center' && 'text-center']" x-text="w.text || '(empty heading)'"></p>
                                                        <div x-show="w.type === 'text'" class="text-sm [&_a]:text-orange [&_a]:underline [&_h2]:text-xl [&_h2]:font-bold [&_h3]:text-lg [&_h3]:font-semibold [&_ol]:list-decimal [&_ol]:pl-5 [&_p]:my-1 [&_ul]:list-disc [&_ul]:pl-5" :class="w.align === 'center' && 'text-center'" x-html="w.html"></div>
                                                        <div x-show="w.type === 'image'">
                                                            <img x-show="w.src" :src="w.src" :alt="w.alt" class="w-full object-cover" :class="[{ '16/9': 'aspect-video', '4/3': 'aspect-[4/3]', '1/1': 'aspect-square', auto: '' }[w.ratio], w.rounded && 'rounded-lg']">
                                                            <p x-show="!w.src" class="grid aspect-video place-items-center rounded-lg bg-white/10 text-xs text-white/70">No picture yet</p>
                                                        </div>
                                                        <p x-show="w.type === 'button'" class="flex" :class="w.align === 'center' ? 'justify-center' : 'justify-start'"><span class="inline-block rounded-full px-5 py-2 text-sm font-bold" :class="w.style === 'solid' ? 'bg-orange text-navy' : 'border-2 border-orange text-orange'" x-text="w.label || '(button)'"></span></p>
                                                        <div x-show="w.type === 'links'">
                                                            <p x-show="w.title" class="border-b border-orange/60 pb-1 font-mono text-xs font-bold uppercase text-orange" x-text="w.title"></p>
                                                            <ul class="text-sm">
                                                                <template x-for="(l, i) in (w.source === 'children' ? childLinks(bld.item) : w.items)" :key="i"><li class="border-b border-white/20 py-1.5 last:border-0" x-text="l.label"></li></template>
                                                            </ul>
                                                        </div>
                                                        <div x-show="w.type === 'card'" class="overflow-hidden rounded-lg border border-white/15">
                                                            <img x-show="w.image" :src="w.image" alt="" class="h-24 w-full object-cover">
                                                            <div class="p-3"><p class="font-display font-semibold" x-text="w.title"></p><p class="text-xs" x-text="w.text"></p><p x-show="w.cta" class="mt-1 font-mono text-xs font-bold uppercase text-orange" x-text="w.cta + ' →'"></p></div>
                                                        </div>
                                                        <div x-show="w.type === 'promo'" class="relative flex min-h-32 items-end overflow-hidden rounded-lg bg-white/10">
                                                            <img x-show="w.image" :src="w.image" alt="" class="absolute inset-0 size-full object-cover"><span class="absolute inset-0 bg-gradient-to-t from-navy/90 to-transparent"></span>
                                                            <div class="relative p-3"><p class="font-display text-lg font-bold" x-text="w.heading"></p><p class="text-xs" x-text="w.text"></p><span x-show="w.label" class="mt-2 inline-block rounded-full bg-orange px-3 py-1 text-xs font-bold text-navy" x-text="w.label"></span></div>
                                                        </div>
                                                        <div x-show="w.type === 'tours'">
                                                            <p x-show="w.title" class="border-b border-orange/60 pb-1 font-mono text-xs font-bold uppercase text-orange" x-text="w.title"></p>
                                                            <div class="mt-2 grid grid-cols-2 gap-2"><template x-for="id in w.ids" :key="id"><p class="rounded border border-white/15 p-2 text-xs font-semibold" x-text="tourName(id)"></p></template></div>
                                                            <p x-show="!w.ids.length" class="text-xs text-white/70">No tours picked yet.</p>
                                                        </div>
                                                        <hr x-show="w.type === 'divider'" class="my-2 border-white/30">
                                                        <div x-show="w.type === 'spacer'" class="rounded border border-dashed border-white/30 text-center text-[10px] text-white/60" :class="{ sm: 'py-1', md: 'py-3', lg: 'py-6' }[w.size]">Spacer</div>
                                                    </div>
                                                </template>
                                                <button type="button" class="w-full rounded border border-dashed border-white/30 py-2 text-xs text-white/80 hover:border-orange hover:text-orange" @click="bld.target = col._uid; bld.tab = 'widgets'">+ Add a widget here</button>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </template>

                            <div class="mt-4 rounded-lg border border-dashed border-white/25 p-3">
                                <p class="mb-2 text-xs font-bold uppercase tracking-wide text-white/80">Add a row</p>
                                <div class="flex flex-wrap gap-2">
                                    <template x-for="p in rowPresets" :key="p.join('-')">
                                        <button type="button" class="flex h-9 w-24 gap-0.5 rounded border border-white/30 p-1 hover:border-orange" :aria-label="'Add row with columns ' + p.join(' + ')" @click="addRow(p)">
                                            <template x-for="(n, i) in p" :key="i"><span class="rounded-sm bg-white/40" :style="`flex:${n}`"></span></template>
                                        </button>
                                    </template>
                                </div>
                            </div>
                        </div>
                        <p class="mx-auto mt-3 max-w-[1100px] text-xs text-muted">This is a preview on the dark panel. On phones the columns stack one under another.</p>
                    </div>
                </div>
            </div>
        </template>
    </div>
</div>
