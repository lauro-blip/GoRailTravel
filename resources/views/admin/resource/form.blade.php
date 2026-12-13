@extends('admin.layout')
@section('title', $config['label'])
@section('heading', \Illuminate\Support\Str::limit($record->exists ? (string) $record->{$config['title']} : 'Add new', 70))
@section('actions')
    <a class="adm-btn-light" href="{{ route('admin.resource.index', $resource) }}">← {{ $config['label'] }}</a>
@endsection
@section('content')

    @php
        $fields = $config['fields'];
        $seoNames = ['seo_title', 'meta_description', 'social_image'];
        $sideChecks = array_keys(array_filter($fields, fn ($f) => $f[0] === 'checkbox'));
        usort($sideChecks, fn ($a, $b) => ($b === 'is_published') <=> ($a === 'is_published'));
        $sideRelations = array_keys(array_filter($fields, fn ($f) => $f[0] === 'relation'));
        $grouped = collect($config['groups'] ?? [])->flatten()->all();
        $groups = [];
        foreach (($config['groups'] ?? []) as $heading => $names) { $groups[$heading] = $names; }
        $rest = array_values(array_diff(array_keys($fields), $grouped, $sideChecks, $sideRelations, $seoNames));
        if ($rest) { $groups = $groups ? $groups + ['More' => $rest] : ['Details' => $rest]; }
        $seo = array_values(array_intersect($seoNames, array_keys($fields)));
    @endphp

    <form method="post" enctype="multipart/form-data" class="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_20rem]" action="{{ $record->exists ? route('admin.resource.update', [$resource, $record->id]) : route('admin.resource.store', $resource) }}">
        @csrf
        @if ($record->exists) @method('put') @endif
        {{-- First submit button, so Enter in a field saves without changing the draft/published state. --}}
        <button type="submit" name="intent" value="keep" class="sr-only" tabindex="-1" aria-hidden="true">Save</button>

        <div class="min-w-0 space-y-5">
            @if (isset($config['url']))
                <div class="adm-card">
                    <label class="adm-label">Web address (starts and ends with /; leave empty to create one from the slug)
                        <input class="adm-input" name="url_path" value="{{ old('url_path', $record->exists ? $record->path() : '') }}">
                    </label>
                </div>
            @endif

            @foreach ($groups as $heading => $names)
                <section class="adm-card space-y-4">
                    <h2 class="text-base font-bold text-navy">{{ $heading }}</h2>
                    <div class="grid gap-4 sm:grid-cols-2">
                        @foreach ($names as $name)
                            @continue(! isset($fields[$name]))
                            @php $wide = in_array($fields[$name][0], ['html', 'textarea', 'lines', 'json', 'image', 'verified']) || in_array($name, ['title']); @endphp
                            <div class="{{ $wide ? 'sm:col-span-2' : '' }}">
                                @include('admin.resource.partials.field', ['name' => $name, 'field' => $fields[$name]])
                            </div>
                        @endforeach
                    </div>
                </section>
            @endforeach

            @if ($record instanceof \App\Models\Package)
                @php
                    $keys = ['id', 'day_number', 'title', 'body', 'start_location', 'end_location', 'train_route', 'travel_duration', 'accommodation', 'meals'];
                    $days = old('days') ?: ($record->exists
                        ? $record->itineraryDays()->orderBy('sort_order')->get()->map(fn ($d) => $d->only($keys) + ['image' => $d->images[0] ?? ''])->all()
                        : []);
                @endphp
                <fieldset x-data="{ days: @js(array_values((array) $days)) }" class="adm-card space-y-3">
                    <legend class="sr-only">Itinerary</legend>
                    <h2 class="text-base font-bold text-navy">Itinerary</h2>
                    {{-- Sends an empty list when every day has been removed. --}}
                    <input type="hidden" name="days" value="" x-bind:disabled="days.length > 0">
                    <template x-for="(day, i) in days" :key="i">
                        <div class="rounded-lg border border-black/15 p-3">
                            <input type="hidden" :name="`days[${i}][id]`" :value="day.id">
                            <div class="grid gap-2 md:grid-cols-3">
                                @foreach (['day_number' => 'Day number', 'title' => 'Title', 'image' => 'Image path', 'start_location' => 'From', 'end_location' => 'To', 'train_route' => 'Train route', 'travel_duration' => 'Journey time', 'accommodation' => 'Overnight', 'meals' => 'Meals'] as $key => $text)
                                    <label class="adm-label">{{ $text }}<input class="adm-input" :name="`days[${i}][{{ $key }}]`" x-model="day.{{ $key }}"></label>
                                @endforeach
                            </div>
                            <div class="adm-label mt-2">Description
                                @include('admin.resource.partials.editor', ['model' => 'day.body', 'inputName' => null, 'inputBind' => '`days[${i}][body]`', 'rows' => 4])
                            </div>
                            <div class="mt-2 flex gap-2">
                                <button type="button" class="adm-btn-light" @click="if (i > 0) days.splice(i - 1, 0, days.splice(i, 1)[0])">Move up</button>
                                <button type="button" class="adm-btn-light text-red-700" @click="days.splice(i, 1)">Remove day</button>
                            </div>
                        </div>
                    </template>
                    <button type="button" class="adm-btn-light" @click="days.push({ day_number: days.length + 1, title: '', body: '' })">Add day</button>
                </fieldset>
            @endif

            @if ($seo)
                <section class="adm-card space-y-4">
                    <h2 class="text-base font-bold text-navy">Search and sharing</h2>
                    @foreach ($seo as $name)
                        @include('admin.resource.partials.field', ['name' => $name, 'field' => $fields[$name]])
                    @endforeach
                </section>
            @endif
        </div>

        <aside class="space-y-5 lg:sticky lg:top-4">
            @php
                $publishKey = collect(['is_published', 'is_active'])->first(fn ($k) => isset($fields[$k]));
                $isLive = $publishKey && ($errors->any() ? old('intent') === 'publish' : ($record->exists && $record->{$publishKey}));
                $others = array_values(array_diff($sideChecks, [$publishKey]));
            @endphp
            <section class="adm-card space-y-3">
                <h2 class="text-base font-bold text-navy">Publish</h2>
                @if ($publishKey)
                    <p class="flex items-center gap-2 text-sm text-ink">Status:
                        <span class="adm-pill {{ $isLive ? '' : 'bg-amber/20' }}">{{ ! $record->exists ? 'New' : ($isLive ? 'Published' : 'Draft') }}</span>
                    </p>
                @endif
                @foreach ($others as $name)
                    <label class="flex items-center gap-2 text-sm font-semibold text-navy">
                        <input type="checkbox" name="{{ $name }}" value="1" @checked($errors->any() ? old($name) : ($record->exists && $record->{$name}))> {{ $fields[$name][1] }}
                    </label>
                @endforeach
                @if (isset($fields['sort_order']) && ! in_array('sort_order', $grouped))
                    @include('admin.resource.partials.field', ['name' => 'sort_order', 'field' => $fields['sort_order']])
                @endif
                <div class="space-y-2 pt-1">
                    @if ($publishKey)
                        <button name="intent" value="publish" class="adm-btn w-full justify-center">{{ $isLive ? 'Update' : 'Publish' }}</button>
                        <button name="intent" value="draft" class="adm-btn-light w-full justify-center">{{ $isLive ? 'Unpublish and save as draft' : 'Save draft' }}</button>
                    @else
                        <button class="adm-btn w-full justify-center">{{ $record->exists ? 'Save changes' : 'Create' }}</button>
                    @endif
                    @if (isset($config['url']))
                        <button type="submit" formaction="{{ route('admin.resource.preview', array_filter([$resource, $record->exists ? $record->id : null])) }}" formmethod="post" formtarget="_blank" class="adm-btn-light w-full justify-center" title="Opens the page with your current changes. Nothing is saved.">Preview changes</button>
                    @endif
                </div>
                @if ($publishKey && $record->exists && $isLive && method_exists($record, 'path') && $path = $record->path())
                    <a href="{{ url($path) }}" target="_blank" rel="noopener" class="block text-center text-xs font-semibold text-blue underline">View live page</a>
                @endif
            </section>

            @foreach ($sideRelations as $name)
                @php
                    $chosen = array_map('intval', (array) old($name, $record->exists ? $record->{$name}->modelKeys() : []));
                    $options = $record->{$name}()->getRelated()->newQuery()->orderBy($fields[$name][2])->get();
                    $byType = $options->groupBy(fn ($o) => $o->type ? (\App\Models\Term::TYPES[$o->type] ?? $o->type) : '');
                @endphp
                <section class="adm-card" x-data="{ q: '' }">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-base font-bold text-navy">{{ $fields[$name][1] }}</h2>
                        <span class="text-xs text-muted"><span x-text="$root.querySelectorAll('input[type=checkbox]:checked').length"></span> ticked</span>
                    </div>
                    @if ($options->count() > 8)
                        <input type="search" x-model="q" placeholder="Filter…" aria-label="Filter {{ $fields[$name][1] }}" class="adm-input">
                    @endif
                    <div class="mt-2 max-h-64 space-y-3 overflow-y-auto pr-1">
                        @foreach ($byType as $typeLabel => $group)
                            <div>
                                @if ($typeLabel !== '')<p class="mb-1 text-xs font-bold uppercase tracking-wide text-muted">{{ $typeLabel }}</p>@endif
                                <div class="space-y-1">
                                    @foreach ($group as $option)
                                        <label class="flex items-start gap-2 text-sm text-ink" x-show="! q || @js(mb_strtolower((string) $option->{$fields[$name][2]})).includes(q.toLowerCase())">
                                            <input type="checkbox" class="mt-0.5" name="{{ $name }}[]" value="{{ $option->id }}" @checked(in_array($option->id, $chosen))>
                                            <span>{{ $option->{$fields[$name][2]} }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endforeach
        </aside>
    </form>

    @if ($record->exists)
        <div class="mt-4 flex flex-wrap items-center gap-3">
            @if (method_exists($record, 'urlPaths'))
                @foreach ($record->urlPaths as $row)
                    <a class="adm-btn-light" href="{{ route('admin.blocks.edit', $row) }}">Edit page content: {{ $row->path }}</a>
                @endforeach
            @endif
            @if ($resource === 'packages')
                <form method="post" action="{{ route('admin.resource.duplicate', [$resource, $record->id]) }}">@csrf<button class="adm-btn-light">Duplicate</button></form>
            @endif
            <form method="post" action="{{ route('admin.resource.destroy', [$resource, $record->id]) }}" onsubmit="return confirm('Delete permanently?')">
                @csrf @method('delete')<button class="adm-btn-light text-red-700">Delete</button>
            </form>
        </div>
    @endif
@endsection
