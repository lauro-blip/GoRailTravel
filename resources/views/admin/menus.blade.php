@extends('admin.layout')
@section('title', 'Menus')
@section('heading', 'Menus')
@section('actions')<a class="adm-btn-light" href="/" target="_blank" rel="noopener">View site</a>@endsection
@section('content')
    @include('admin.partials.menu-builder-js')

    <div class="mb-4 flex gap-1 border-b border-black/15" role="tablist">
        <a role="tab" aria-selected="{{ $tab === 'edit' ? 'true' : 'false' }}" href="{{ route('admin.menus.index', ['menu' => $key]) }}" class="-mb-px rounded-t-lg border border-b-0 px-4 py-2 text-sm font-semibold {{ $tab === 'edit' ? 'border-black/15 bg-white text-navy' : 'border-transparent text-muted hover:text-navy' }}">Edit Menus</a>
        <a role="tab" aria-selected="{{ $tab === 'locations' ? 'true' : 'false' }}" href="{{ route('admin.menus.index', ['menu' => $key, 'tab' => 'locations']) }}" class="-mb-px rounded-t-lg border border-b-0 px-4 py-2 text-sm font-semibold {{ $tab === 'locations' ? 'border-black/15 bg-white text-navy' : 'border-transparent text-muted hover:text-navy' }}">Manage Locations</a>
    </div>

    @if ($tab === 'locations')
        <div class="adm-card overflow-x-auto !p-0">
            <table class="adm-table">
                <thead><tr><th>Menu</th><th>Shown on the website in</th><th>Items</th><th></th></tr></thead>
                <tbody>
                    @foreach ($menus as $k => [$label, $place])
                        <tr>
                            <td class="font-semibold text-navy">{{ $label }}</td>
                            <td>{{ $place }}</td>
                            <td>{{ \App\Models\MenuItem::where('menu', $k)->count() }}</td>
                            <td class="text-right"><a class="adm-btn-light" href="{{ route('admin.menus.index', ['menu' => $k]) }}">Edit</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
    <form method="get" class="adm-card mb-5 flex flex-wrap items-center gap-3">
        <label for="menu-pick" class="text-sm font-semibold text-navy">Select a menu to edit:</label>
        <select id="menu-pick" name="menu" class="adm-input !mt-0 !w-auto min-w-48" onchange="this.form.submit()">
            @foreach ($menus as $k => [$label])<option value="{{ $k }}" @selected($k === $key)>{{ $label }}</option>@endforeach
        </select>
        <noscript><button class="adm-btn-light">Select</button></noscript>
        <span class="text-sm text-muted">Shown in: {{ $where }}. Remember to save your changes.</span>
    </form>

    @if ($errors->has('payload'))<p class="mb-4 rounded-lg border border-red-300 bg-red-50 p-3 text-sm text-red-800" role="alert">{{ $errors->first('payload') }}</p>@endif

    <form method="post" action="{{ route('admin.menus.update', $key) }}" @submit="submit($event)"
          x-data="menuBuilder(@js(['items' => $items, 'sources' => $sources, 'maxDepth' => $maxDepth, 'mega' => $mega, 'layouts' => $layouts, 'uploadUrl' => route('admin.menus.image'), 'csrf' => csrf_token()]))"
          class="grid items-start gap-6 lg:grid-cols-[19rem_minmax(0,1fr)]">
        @csrf @method('put')
        <input type="hidden" name="payload" x-ref="payload">

        {{-- Add menu items --}}
        <aside class="space-y-2 lg:sticky lg:top-4">
            <h2 class="text-lg font-bold text-navy">Add menu items</h2>
            @foreach ($sources as $group => $source)
                <section class="adm-card !p-0">
                    <button type="button" class="flex w-full items-center justify-between px-4 py-3 text-left text-sm font-bold text-navy" @click="openGroup = openGroup === '{{ $group }}' ? null : '{{ $group }}'" :aria-expanded="openGroup === '{{ $group }}'">
                        {{ $source['label'] }} <span class="text-xs font-normal text-muted">{{ count($source['items']) }}</span>
                    </button>
                    <div x-cloak x-show="openGroup === '{{ $group }}'" class="border-t border-black/10 p-3">
                        <input type="search" class="adm-input !mt-0" placeholder="Search…" aria-label="Search {{ $source['label'] }}" x-model="search['{{ $group }}']">
                        <div class="mt-2 max-h-56 space-y-1 overflow-y-auto rounded border border-black/10 p-2">
                            @foreach ($source['items'] as $i => $link)
                                <label class="flex items-start gap-2 text-sm text-ink" x-show="visible('{{ $group }}', @js($link))">
                                    <input type="checkbox" class="mt-0.5" value="{{ $link['url'] }}" x-model="picked['{{ $group }}']"> <span>{{ $link['label'] }}</span>
                                </label>
                            @endforeach
                        </div>
                        <div class="mt-2 flex items-center justify-between gap-2">
                            <label class="flex items-center gap-2 text-xs text-muted"><input type="checkbox" @change="tick('{{ $group }}', $event.target.checked)"> Select all</label>
                            <button type="button" class="adm-btn-light" @click="addPicked('{{ $group }}')">Add to menu</button>
                        </div>
                    </div>
                </section>
            @endforeach
            <section class="adm-card !p-0">
                <button type="button" class="flex w-full items-center justify-between px-4 py-3 text-left text-sm font-bold text-navy" @click="openGroup = openGroup === 'custom' ? null : 'custom'" :aria-expanded="openGroup === 'custom'">Custom links</button>
                <div x-cloak x-show="openGroup === 'custom'" class="space-y-2 border-t border-black/10 p-3">
                    <label class="adm-label">Link text<input class="adm-input" x-model="custom.label" @keydown.enter.prevent="addCustom()"></label>
                    <label class="adm-label">URL<input class="adm-input" x-model="custom.url" placeholder="https://" @keydown.enter.prevent="addCustom()"></label>
                    <p class="text-xs text-muted">Leave the URL empty for a heading that only opens a menu. Use https://, a path like /about-us/, mailto: or tel:.</p>
                    <button type="button" class="adm-btn-light" @click="addCustom()">Add to menu</button>
                </div>
            </section>
            <p x-show="message" x-cloak class="text-sm text-red-700" role="alert" x-text="message"></p>
        </aside>

        {{-- Menu structure --}}
        <div class="min-w-0">
            <h2 class="mb-2 text-lg font-bold text-navy">Menu structure</h2>
            <div class="adm-card space-y-4">
                <div class="flex flex-wrap items-center gap-3">
                    <span class="text-sm font-semibold text-navy">Menu name</span>
                    <span class="rounded-lg border border-black/15 bg-black/5 px-3 py-1.5 text-sm">{{ $name }}</span>
                    <span class="text-xs text-muted" x-text="count + ' items'"></span>
                    <span class="ml-auto flex gap-2">
                        <button type="button" class="adm-btn-light" @click="foldAll(true)">Fold sub levels</button>
                        <button type="button" class="adm-btn-light" @click="foldAll(false)">Unfold all</button>
                    </span>
                </div>
                <p class="text-sm text-muted">
                    Drag items into the order you prefer, or use the arrows inside each item. Click the arrow on the right of an item to reveal more options.
                    @if ($mega) Turn on <strong>Enable mega menu</strong> on a top-level item to choose a mega menu layout and edit its content.@endif
                    @if ($maxDepth === 0) This menu is a single list; it has no sub items.@endif
                </p>

                <p x-show="items.length === 0" x-cloak class="rounded-lg border border-dashed border-black/20 p-6 text-center text-sm text-muted">This menu is empty. Add pages from the left.</p>

                <ul class="space-y-2" @dragover.prevent @drop.prevent>
                    <template x-for="(item, i) in items" :key="item.uid">
                        <li :style="`margin-left:${item.depth * 28}px`" :class="dragUid === item.uid && 'opacity-40'" x-show="!hidden(i)">
                            <div class="relative rounded-lg border bg-gray-50" :class="item.open ? 'border-blue' : 'border-black/20'">
                                <div x-show="overUid === item.uid && overPos === 'before' && dragUid !== item.uid" class="absolute inset-x-0 -top-1.5 h-1 rounded bg-blue"></div>
                                <div x-show="overUid === item.uid && overPos === 'after' && dragUid !== item.uid" class="absolute inset-x-0 -bottom-1.5 h-1 rounded bg-blue"></div>
                                <div class="flex cursor-pointer items-center gap-2 px-3 py-2.5" @click="item.open = !item.open" draggable="true" @dragstart="dragStart(item, $event)" @dragover="dragOver(item, $event)" @drop="drop(item, $event)" @dragend="dragEnd()">
                                    <button type="button" class="grid size-6 shrink-0 place-items-center rounded text-muted hover:bg-black/10" x-show="hasKids(i)" x-cloak @click.stop="item.folded = !item.folded" :aria-expanded="!item.folded" :aria-label="(item.folded ? 'Show' : 'Hide') + ' sub items of ' + item.label">
                                        <svg class="size-3.5 transition-transform" :class="!item.folded && 'rotate-90'" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M7.5 5.5 12 10l-4.5 4.5z"/></svg>
                                    </button>
                                    <span class="cursor-grab select-none text-muted" aria-hidden="true" title="Drag to reorder">⋮⋮</span>
                                    <span class="min-w-0 flex-1 truncate text-sm font-bold text-navy" x-text="item.label || '(no label)'"></span>
                                    @if ($mega)
                                    <button type="button" x-show="isMega(item)" x-cloak class="rounded bg-blue px-2 py-1 text-[11px] font-bold text-white hover:bg-navy" title="Change this mega menu's layout and content" @click.stop="openMega(item)">Mega Menu · Edit layout</button>
                                    <button type="button" x-show="item.depth === 0 && !isMega(item)" x-cloak class="rounded border border-blue px-2 py-1 text-[11px] font-bold text-blue hover:bg-blue hover:text-white" @click.stop="toggleMega(item, true); openMega(item)">+ Add mega menu</button>
                                    @endif
                                    <span x-show="!item.is_visible" x-cloak class="rounded bg-amber/30 px-1.5 py-0.5 text-[11px] font-bold text-navy">Hidden</span>
                                    <span class="hidden text-xs text-muted sm:inline" x-text="typeOf(item)"></span>
                                    <button type="button" class="grid size-8 place-items-center rounded hover:bg-black/10" @click.stop="item.open = !item.open" :aria-expanded="item.open" :aria-label="'Options for ' + item.label">
                                        <svg class="size-4 transition-transform" :class="item.open && 'rotate-180'" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M5.5 7.5 10 12l4.5-4.5z"/></svg>
                                    </button>
                                </div>

                                <div x-show="item.open" x-cloak class="space-y-4 border-t border-black/15 bg-white p-4">
                                    <div class="grid gap-3 sm:grid-cols-2">
                                        <label class="adm-label">Navigation label<input class="adm-input" x-model="item.label"></label>
                                        <label class="adm-label">URL<input class="adm-input" x-model="item.url" placeholder="Empty = heading only"></label>
                                        <label class="adm-label sm:col-span-2">Description (shown under the link in mega menus)<input class="adm-input" x-model="item.description" maxlength="255"></label>
                                        <div class="sm:col-span-2">
                                            <label class="adm-label">Picture (optional)<input class="adm-input" x-model="item.image" placeholder="/storage/… or https://…"></label>
                                            <div class="mt-1 flex flex-wrap items-center gap-3 text-xs">
                                                <label class="font-semibold text-blue underline">Upload <input type="file" accept="image/*" class="sr-only" @change="upload(item, 'image', $event)"></label>
                                                <span x-show="uploading === item.uid + 'image'" x-cloak>Uploading…</span>
                                                <img x-show="item.image" x-cloak :src="item.image" alt="" class="h-12 rounded">
                                                <button type="button" x-show="item.image" x-cloak class="text-red-700 underline" @click="item.image = ''">Remove picture</button>
                                            </div>
                                        </div>
                                        <label class="adm-label" x-show="item.depth > 0" x-cloak>Icon (when there is no picture)
                                            <select class="adm-input" x-model="item.icon">
                                                @foreach ($icons as $icon)<option value="{{ $icon }}">{{ $icon ?: 'None' }}</option>@endforeach
                                            </select>
                                        </label>
                                    </div>
                                    <div class="flex flex-wrap gap-x-6 gap-y-2 text-sm font-semibold text-navy">
                                        <label class="flex items-center gap-2"><input type="checkbox" x-model="item.new_tab"> Open link in a new tab</label>
                                        <label class="flex items-center gap-2"><input type="checkbox" :checked="!item.is_visible" @change="item.is_visible = !$event.target.checked"> Hide from the website</label>
                                    </div>

                                    @if ($mega)
                                        <div x-show="item.depth === 0" x-cloak class="flex flex-wrap items-center gap-2 rounded-lg border border-blue/30 bg-blue/5 p-3">
                                            <span class="text-sm font-bold text-navy" x-text="isMega(item) ? 'Mega menu: ' + layouts[item.layout] : 'Simple dropdown'"></span>
                                            <button type="button" class="adm-btn-light ml-auto" @click="openMega(item)">Mega menu, icon and badge settings…</button>
                                        </div>
                                    @endif

                                    <div class="flex flex-wrap gap-2 border-t border-black/10 pt-3">
                                        <button type="button" class="adm-btn-light" @click="move(i, -1)">Move up</button>
                                        <button type="button" class="adm-btn-light" @click="move(i, 1)">Move down</button>
                                        @if ($maxDepth > 0)
                                            <button type="button" class="adm-btn-light" :disabled="!canIndent(i)" :class="!canIndent(i) && 'opacity-40'" @click="indent(i)">Make sub item →</button>
                                            <button type="button" class="adm-btn-light" x-show="item.depth > 0" x-cloak @click="outdent(i)">← Move out</button>
                                        @endif
                                        <button type="button" class="adm-btn-light ml-auto text-red-700" @click="remove(i)">Remove</button>
                                    </div>
                                </div>
                            </div>
                        </li>
                    </template>
                </ul>

                <div class="sticky bottom-0 -mx-4 -mb-4 flex items-center gap-3 rounded-b-xl border-t border-black/10 bg-white/95 px-4 py-3 backdrop-blur sm:-mx-5 sm:-mb-5 sm:px-5">
                    <button class="adm-btn">Save Menu</button>
                    <span x-show="dirty" x-cloak class="text-sm font-semibold text-orange-ink">You have unsaved changes.</span>
                </div>
            </div>
        </div>
        @include('admin.partials.menu-modal')
        @include('admin.partials.menu-builder-modal')
    </form>
    @endif
@endsection
