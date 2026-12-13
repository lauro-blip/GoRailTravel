@php
    [$type, $label] = $field;
    $value = old($name, $record->{$name} ?? null);
@endphp
@if ($type === 'verified')
    <label class="flex items-center gap-2 text-sm font-semibold text-navy">
        <input type="checkbox" name="{{ $name }}" value="1" @checked($errors->any() ? old($name) : $record->{$name})> {{ $label }}
        @if ($record->{$name})<span class="font-normal text-muted">since {{ $record->{$name}->format('j M Y') }}</span>@endif
    </label>
@elseif ($type === 'select')
    <label class="adm-label">{{ $label }}
        <select class="adm-input" name="{{ $name }}">
            <option value="">—</option>
            @foreach ($field[2]() as $key => $text)<option value="{{ $key }}" @selected((string) $value === (string) $key)>{{ $text }}</option>@endforeach
        </select>
    </label>
@elseif ($type === 'html')
    <div class="adm-label">{{ $label }}
        @include('admin.resource.partials.editor', ['inputName' => $name, 'value' => $value, 'label' => $label, 'rows' => 10])
    </div>
@elseif (in_array($type, ['textarea', 'lines', 'json']))
    @php
        if (is_array($value)) {
            $value = $type === 'json' ? json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : implode("\n", $value);
        }
    @endphp
    <label class="adm-label">{{ $label }}
        <textarea class="adm-input {{ $type === 'json' ? 'font-mono !text-xs' : '' }}" name="{{ $name }}" rows="{{ $type === 'textarea' ? 3 : 7 }}">{{ $value }}</textarea>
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
