@extends('admin.layout')
@section('title', $config['label'])
@section('content')
    <p class="mb-2 text-sm"><a class="text-blue underline" href="{{ route('admin.resource.index', $resource) }}">← {{ $config['label'] }}</a></p>
    <h1 class="mb-4 text-2xl font-bold text-navy">{{ $record->exists ? $record->{$config['title']} : 'Add new' }}</h1>

    <form method="post" enctype="multipart/form-data" class="adm-card space-y-4" action="{{ $record->exists ? route('admin.resource.update', [$resource, $record->id]) : route('admin.resource.store', $resource) }}">
        @csrf
        @if ($record->exists) @method('put') @endif

        @if (isset($config['url']))
            <label class="adm-label">Web address (starts and ends with /; leave empty to create one from the slug)
                <input class="adm-input" name="url_path" value="{{ old('url_path', $record->exists ? $record->path() : '') }}">
            </label>
        @endif

        @foreach ($config['fields'] as $name => $field)
            @php
                [$type, $label] = $field;
                $value = old($name, $record->{$name} ?? null);
            @endphp
            @if (in_array($type, ['checkbox', 'verified']))
                <label class="flex items-center gap-2 text-sm font-semibold text-navy">
                    <input type="checkbox" name="{{ $name }}" value="1" @checked($errors->any() ? old($name) : $record->{$name})> {{ $label }}
                    @if ($type === 'verified' && $record->{$name})<span class="font-normal text-muted">since {{ $record->{$name}->format('j M Y') }}</span>@endif
                </label>
            @elseif ($type === 'relation')
                @php
                    $chosen = old($name, $record->exists ? $record->{$name}->modelKeys() : []);
                @endphp
                <label class="adm-label">{{ $label }} (hold Ctrl or Cmd to pick several)
                    <select class="adm-input h-40" name="{{ $name }}[]" multiple>
                        @foreach ($record->{$name}()->getRelated()->newQuery()->orderBy($field[2])->get() as $option)
                            <option value="{{ $option->id }}" @selected(in_array($option->id, $chosen))>{{ $option->{$field[2]} }}{{ $option->type ? ' ('.$option->type.')' : '' }}</option>
                        @endforeach
                    </select>
                </label>
            @elseif ($type === 'select')
                <label class="adm-label">{{ $label }}
                    <select class="adm-input" name="{{ $name }}">
                        <option value="">—</option>
                        @foreach ($field[2]() as $key => $text)<option value="{{ $key }}" @selected((string) $value === (string) $key)>{{ $text }}</option>@endforeach
                    </select>
                </label>
            @elseif (in_array($type, ['textarea', 'html', 'lines', 'json']))
                @php
                    if (is_array($value)) {
                        $value = $type === 'json' ? json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : implode("\n", $value);
                    }
                @endphp
                <label class="adm-label">{{ $label }}{{ $type === 'html' ? ' (HTML)' : '' }}
                    <textarea class="adm-input {{ in_array($type, ['html', 'json']) ? 'font-mono !text-xs' : '' }}" name="{{ $name }}" rows="{{ $type === 'textarea' ? 3 : 7 }}">{{ $value }}</textarea>
                </label>
            @elseif ($type === 'image')
                <div>
                    <label class="adm-label">{{ $label }}<input class="adm-input" name="{{ $name }}" value="{{ $value }}"></label>
                    <label class="mt-1 block text-xs">or upload: <input type="file" name="{{ $name }}_file" accept="image/*"></label>
                    @if ($preview = \App\Support\Img::url($record->{$name}))<img src="{{ $preview }}" alt="" class="mt-2 h-24 rounded">@endif
                </div>
            @else
                @php
                    if ($type === 'datetime' && $value instanceof \DateTimeInterface) { $value = $value->format('Y-m-d\TH:i'); }
                    $value ??= $name === 'currency' ? 'USD' : null;
                @endphp
                <label class="adm-label">{{ $label }}
                    <input class="adm-input" name="{{ $name }}" value="{{ $value }}" type="{{ ['number' => 'number', 'money' => 'number', 'datetime' => 'datetime-local'][$type] ?? 'text' }}" @if ($type === 'money') step="0.01" @endif>
                </label>
            @endif
        @endforeach

        @if ($record instanceof \App\Models\Package)
            @php
                $keys = ['id', 'day_number', 'title', 'body', 'start_location', 'end_location', 'train_route', 'travel_duration', 'accommodation', 'meals'];
                $days = old('days') ?: ($record->exists
                    ? $record->itineraryDays()->orderBy('sort_order')->get()->map(fn ($d) => $d->only($keys) + ['image' => $d->images[0] ?? ''])->all()
                    : []);
            @endphp
            <fieldset x-data="{ days: @js(array_values((array) $days)) }" class="space-y-3">
                <legend class="text-lg font-bold text-navy">Itinerary</legend>
                {{-- Sends an empty list when every day has been removed. --}}
                <input type="hidden" name="days" value="" x-bind:disabled="days.length > 0">
                <template x-for="(day, i) in days" :key="i">
                    <div class="rounded border border-black/15 p-3">
                        <input type="hidden" :name="`days[${i}][id]`" :value="day.id">
                        <div class="grid gap-2 md:grid-cols-3">
                            @foreach (['day_number' => 'Day number', 'title' => 'Title', 'image' => 'Image path', 'start_location' => 'From', 'end_location' => 'To', 'train_route' => 'Train route', 'travel_duration' => 'Journey time', 'accommodation' => 'Overnight', 'meals' => 'Meals'] as $key => $text)
                                <label class="adm-label">{{ $text }}<input class="adm-input" :name="`days[${i}][{{ $key }}]`" x-model="day.{{ $key }}"></label>
                            @endforeach
                        </div>
                        <label class="adm-label mt-2">Description (HTML)<textarea class="adm-input font-mono !text-xs" rows="4" :name="`days[${i}][body]`" x-model="day.body"></textarea></label>
                        <div class="mt-2 flex gap-2">
                            <button type="button" class="adm-btn-light" @click="if (i > 0) days.splice(i - 1, 0, days.splice(i, 1)[0])">Move up</button>
                            <button type="button" class="adm-btn-light text-red-700" @click="days.splice(i, 1)">Remove day</button>
                        </div>
                    </div>
                </template>
                <button type="button" class="adm-btn-light" @click="days.push({ day_number: days.length + 1, title: '', body: '' })">Add day</button>
            </fieldset>
        @endif

        <button class="adm-btn">Save</button>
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
