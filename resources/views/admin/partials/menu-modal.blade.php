{{-- Mega menu settings dialog (same idea as the WordPress mega menu dialog). Lives inside the menuBuilder scope. --}}
@php
    $schematics = [
        'cards' => '<rect x="1" y="2" width="10" height="20" rx="1.5" fill="currentColor" opacity=".25"/><rect x="13" y="2" width="6" height="9" rx="1" fill="currentColor"/><rect x="21" y="2" width="6" height="9" rx="1" fill="currentColor"/><rect x="29" y="2" width="6" height="9" rx="1" fill="currentColor"/><rect x="13" y="13" width="6" height="9" rx="1" fill="currentColor"/><rect x="21" y="13" width="6" height="9" rx="1" fill="currentColor"/><rect x="29" y="13" width="6" height="9" rx="1" fill="currentColor"/>',
        'columns' => '<g fill="currentColor"><rect x="1" y="3" width="10" height="2" rx="1"/><rect x="13" y="3" width="10" height="2" rx="1"/><rect x="25" y="3" width="10" height="2" rx="1"/></g><g fill="currentColor" opacity=".35"><rect x="1" y="8" width="10" height="4" rx="1"/><rect x="1" y="14" width="10" height="4" rx="1"/><rect x="13" y="8" width="10" height="4" rx="1"/><rect x="13" y="14" width="10" height="4" rx="1"/><rect x="25" y="8" width="10" height="4" rx="1"/><rect x="25" y="14" width="10" height="4" rx="1"/></g>',
        'destinations' => '<g fill="currentColor"><rect x="1" y="3" width="9" height="3" rx="1"/><rect x="1" y="8" width="9" height="3" rx="1" opacity=".5"/><rect x="1" y="13" width="9" height="3" rx="1" opacity=".5"/><rect x="13" y="3" width="9" height="3" rx="1"/><rect x="13" y="8" width="9" height="3" rx="1" opacity=".5"/><rect x="25" y="3" width="10" height="2" rx="1" opacity=".5"/><rect x="25" y="7" width="10" height="2" rx="1" opacity=".5"/><rect x="25" y="11" width="10" height="2" rx="1" opacity=".5"/></g>',
        'builder' => '<rect x="1" y="2" width="16" height="9" rx="1.5" fill="currentColor"/><rect x="19" y="2" width="16" height="9" rx="1.5" fill="currentColor" opacity=".4"/><rect x="1" y="13" width="10" height="9" rx="1.5" fill="currentColor" opacity=".4"/><rect x="13" y="13" width="10" height="9" rx="1.5" fill="currentColor"/><rect x="25" y="13" width="10" height="9" rx="1.5" fill="currentColor" opacity=".4"/>',
        'custom' => '<g fill="currentColor"><rect x="2" y="3" width="18" height="3" rx="1.5"/></g><g fill="currentColor" opacity=".4"><rect x="2" y="9" width="32" height="2" rx="1"/><rect x="2" y="13" width="28" height="2" rx="1"/><rect x="2" y="17" width="22" height="2" rx="1"/></g>',
    ];
@endphp
<div x-cloak x-show="modalItem" x-transition.opacity.duration.150ms class="fixed inset-0 z-[60] grid place-items-center overflow-y-auto bg-black/50 p-4" @keydown.escape.window="modalItem && cancelMega()" @click.self="cancelMega()">
    <div x-ref="dialog" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="mega-title" class="my-8 w-full max-w-2xl rounded-2xl bg-white shadow-2xl focus:outline-none" x-show="modalItem" @click.stop @keydown.enter="if ($event.target.tagName === 'INPUT') $event.preventDefault()">
        <template x-if="modalItem">
            <div>
                <div class="flex items-start justify-between gap-4 border-b border-black/10 px-6 pt-4">
                    <div class="flex flex-wrap gap-1" role="tablist">
                        <template x-for="t in [['content','Content'],['icon','Icon'],['badge','Badge'],['setting','Setting']]" :key="t[0]">
                            <button type="button" role="tab" :aria-selected="modalTab === t[0]" class="-mb-px border-b-2 px-3 pb-3 pt-1 text-sm font-semibold" :class="modalTab === t[0] ? 'border-navy text-navy' : 'border-transparent text-muted hover:text-navy'" @click="modalTab = t[0]; modalView = 'main'" x-text="t[1]"></button>
                        </template>
                    </div>
                    <button type="button" class="grid size-8 place-items-center rounded text-xl leading-none text-muted hover:bg-black/10" aria-label="Close without applying" @click="cancelMega()">×</button>
                </div>

                <div class="space-y-5 px-6 py-5">
                    <h2 id="mega-title" class="sr-only" x-text="'Settings for ' + modalItem.label"></h2>

                    {{-- CONTENT: main --}}
                    <div x-show="modalTab === 'content' && modalView === 'main'" class="space-y-5">
                        <div class="flex items-center justify-between gap-4 rounded-xl bg-blue/10 px-4 py-3">
                            <div><p class="text-sm font-bold text-navy">Megamenu Enabled</p><p class="text-sm text-muted">Show a mega menu panel for “<span x-text="modalItem.label"></span>”</p></div>
                            <button type="button" role="switch" :aria-checked="isMega(modalItem)" aria-label="Enable mega menu" class="relative h-6 w-11 shrink-0 rounded-full transition" :class="isMega(modalItem) ? 'bg-blue' : 'bg-gray-300'" @click="toggleMega(modalItem, !isMega(modalItem))">
                                <span class="absolute left-0.5 top-0.5 size-5 rounded-full bg-white shadow transition-transform" :class="isMega(modalItem) && 'translate-x-5'"></span>
                            </button>
                        </div>

                        <div x-show="isMega(modalItem)" x-cloak class="space-y-5">
                            <fieldset>
                                <legend class="text-sm font-bold text-navy">Mega menu layout</legend>
                                <div class="mt-2 grid gap-3 sm:grid-cols-2">
                                    @foreach ($layouts as $value => $text)
                                        @continue($value === 'dropdown')
                                        <label class="cursor-pointer rounded-xl border p-3 text-sm transition" :class="modalItem.layout === '{{ $value }}' ? 'border-blue bg-blue/5 ring-2 ring-blue/20' : 'border-black/15 hover:border-blue/50'">
                                            <input type="radio" class="sr-only" value="{{ $value }}" x-model="modalItem.layout">
                                            <svg viewBox="0 0 36 24" class="mb-2 h-14 w-full rounded bg-gray-50 p-1.5 text-navy" aria-hidden="true">{!! $schematics[$value] !!}</svg>
                                            <span class="font-semibold text-navy">{{ $text }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </fieldset>

                            <button type="button" class="flex w-full items-center justify-between rounded-xl bg-blue/10 px-4 py-3 text-left hover:bg-blue/15" @click="modalItem.layout === 'builder' ? openBuilder(modalItem) : modalView = 'content'">
                                <span><span class="block text-sm font-bold text-navy">Edit Mega-Menu Content</span><span class="block text-xs text-muted" x-text="modalItem.layout === 'builder' ? 'Open the builder: rows, columns and widgets' : modalItem.layout === 'custom' ? 'Write the panel with the visual editor' : (modalItem.layout === 'cards' ? 'Intro panel text and picture, and the cards' : 'Links, pictures and structure')"></span></span>
                                <span aria-hidden="true" class="text-xl text-muted">→</span>
                            </button>

                            <fieldset>
                                <legend class="text-sm font-bold text-navy">Mobile submenu display</legend>
                                <div class="mt-2 grid gap-3 sm:grid-cols-2">
                                    <label class="cursor-pointer rounded-xl border p-3 text-sm" :class="modalItem.mobile_display !== 'content' ? 'border-blue bg-blue/5 ring-2 ring-blue/20' : 'border-black/15'">
                                        <input type="radio" class="sr-only" value="list" x-model="modalItem.mobile_display">
                                        <span class="block font-semibold text-navy">Submenu list</span><span class="text-muted">Use the sub items as a simple list on phones.</span>
                                    </label>
                                    <label class="rounded-xl border p-3 text-sm" :class="[['custom','builder'].includes(modalItem.layout) ? 'cursor-pointer' : 'opacity-50', modalItem.mobile_display === 'content' ? 'border-blue bg-blue/5 ring-2 ring-blue/20' : 'border-black/15']">
                                        <input type="radio" class="sr-only" value="content" x-model="modalItem.mobile_display" :disabled="!['custom','builder'].includes(modalItem.layout)">
                                        <span class="block font-semibold text-navy">Mega menu content</span><span class="text-muted">Show the builder or simple content on phones too. Needs one of those layouts.</span>
                                    </label>
                                </div>
                            </fieldset>
                        </div>
                        <p x-show="!isMega(modalItem)" x-cloak class="text-sm text-muted">Turned off: the sub items open as a simple dropdown list.</p>
                    </div>

                    {{-- CONTENT: editor view --}}
                    <div x-show="modalTab === 'content' && modalView === 'content'" x-cloak class="space-y-4">
                        <button type="button" class="text-sm font-semibold text-blue underline" @click="modalView = 'main'">← Back to mega menu settings</button>
                        <h3 class="text-base font-bold text-navy" x-text="layouts[modalItem.layout]"></h3>

                        <div x-show="modalItem.layout === 'cards'" x-cloak class="grid gap-3 sm:grid-cols-2">
                            <p class="text-xs text-muted sm:col-span-2">The sub items under this menu become the cards on the right. This is the intro panel on the left.</p>
                            <label class="adm-label">Panel heading<input class="adm-input" x-model="modalItem.panel_heading"></label>
                            <label class="adm-label">Accent line (orange italic)<input class="adm-input" x-model="modalItem.panel_accent"></label>
                            <label class="adm-label sm:col-span-2">Panel text<textarea class="adm-input" rows="3" maxlength="500" x-model="modalItem.panel_text"></textarea></label>
                            <div class="sm:col-span-2">
                                <label class="adm-label">Panel background picture<input class="adm-input" x-model="modalItem.panel_image" placeholder="/storage/… or https://…"></label>
                                <div class="mt-1 flex items-center gap-3 text-xs">
                                    <label class="font-semibold text-blue underline">Upload <input type="file" accept="image/*" class="sr-only" @change="upload(modalItem, 'panel_image', $event)"></label>
                                    <img x-show="modalItem.panel_image" :src="modalItem.panel_image" alt="" class="h-12 rounded">
                                </div>
                            </div>
                        </div>

                        <template x-if="modalItem.layout === 'custom'">
                            <div class="adm-label">Mega menu content
                                @include('admin.resource.partials.editor', ['model' => 'modalItem.content', 'inputBind' => 'null', 'rows' => 10, 'label' => 'Mega menu content'])
                                <span class="mt-1 block text-xs font-normal text-muted">Headings, text, lists and links. The sub items are not shown in this layout.</span>
                            </div>
                        </template>

                        <div x-show="['columns','destinations','cards'].includes(modalItem.layout)" x-cloak class="rounded-xl border border-black/10 bg-gray-50 p-4 text-sm text-ink">
                            <p class="font-semibold text-navy"><span x-text="childCount(modalItem)"></span> sub items directly under this menu.</p>
                            <p class="mt-1" x-show="modalItem.layout === 'columns'">Sub items are the column headings; the items under each one are the links, shown with a picture or icon.</p>
                            <p class="mt-1" x-show="modalItem.layout === 'destinations'">Build it in levels: a sub item (for example “Explore by region”) → regions → countries → cities. A second sub item can list popular cities as quick links.</p>
                            <p class="mt-1" x-show="modalItem.layout === 'cards'">Each sub item is a card. Give it a picture and a short description.</p>
                            <button type="button" class="adm-btn-light mt-3" @click="showChildren(modalItem)">Close and edit the sub items</button>
                        </div>
                    </div>

                    {{-- ICON --}}
                    <div x-show="modalTab === 'icon'" x-cloak class="space-y-3">
                        <p class="text-sm text-muted">An optional icon shown before the label in the header menu.</p>
                        <label class="adm-label">Icon
                            <select class="adm-input" x-model="modalItem.icon">
                                @foreach ($icons as $icon)<option value="{{ $icon }}">{{ $icon ?: 'None' }}</option>@endforeach
                            </select>
                        </label>
                    </div>

                    {{-- BADGE --}}
                    <div x-show="modalTab === 'badge'" x-cloak class="space-y-3">
                        <p class="text-sm text-muted">A small pill after the label, such as “New” or “Hot”. Keep it short and true: only mark things that really are new or on offer.</p>
                        <label class="adm-label">Badge text<input class="adm-input" maxlength="20" x-model="modalItem.badge_text" placeholder="New"></label>
                        <fieldset>
                            <legend class="text-sm font-bold text-navy">Colour</legend>
                            <div class="mt-2 flex flex-wrap gap-2">
                                @foreach ($badgeColors as $color => $classes)
                                    <label class="cursor-pointer"><input type="radio" class="peer sr-only" value="{{ $color }}" x-model="modalItem.badge_color"><span class="inline-block rounded-full px-3 py-1 text-xs font-bold ring-offset-2 peer-checked:ring-2 peer-checked:ring-navy peer-focus-visible:ring-2 {{ $classes }}">{{ ucfirst($color) }}</span></label>
                                @endforeach
                            </div>
                        </fieldset>
                        <p class="text-sm text-muted" x-show="modalItem.badge_text">Preview: <span class="ml-1 inline-block rounded-full px-2 py-0.5 text-[11px] font-bold" :class="{ orange: 'bg-orange text-navy', blue: 'bg-blue text-white', green: 'bg-green-600 text-white', red: 'bg-red-600 text-white' }[modalItem.badge_color]" x-text="modalItem.badge_text"></span></p>
                    </div>

                    {{-- SETTING --}}
                    <div x-show="modalTab === 'setting'" x-cloak class="space-y-3">
                        <label class="adm-label">Navigation label<input class="adm-input" x-model="modalItem.label"></label>
                        <label class="adm-label">URL<input class="adm-input" x-model="modalItem.url" placeholder="Empty = only opens the menu"></label>
                        <label class="flex items-center gap-2 text-sm font-semibold text-navy"><input type="checkbox" x-model="modalItem.new_tab"> Open link in a new tab</label>
                        <label class="flex items-center gap-2 text-sm font-semibold text-navy"><input type="checkbox" :checked="!modalItem.is_visible" @change="modalItem.is_visible = !$event.target.checked"> Hide from the website</label>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-3 border-t border-black/10 px-6 py-4">
                    <p x-show="message" x-cloak class="mr-auto text-sm text-red-700" x-text="message"></p>
                    <button type="button" class="adm-btn-light" @click="cancelMega()">Cancel</button>
                    <button type="button" class="adm-btn" @click="saveMega()">Save Changes</button>
                </div>
            </div>
        </template>
    </div>
</div>
