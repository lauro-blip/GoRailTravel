{{-- Visual editor. Pass inputName (plain field) or inputBind + model (inside an Alpine loop). --}}
@php $isBound = ! empty($inputBind); @endphp
<div x-data="wysiwyg" @if ($isBound) x-effect="{{ $model }}; pull()" @endif class="mt-1">
    <div class="wys-bar" role="toolbar" aria-label="Formatting" x-show="! source">
        <select class="rounded border border-black/20 bg-white px-1.5 py-1 text-sm" aria-label="Paragraph style" @change="block($event)">
            <option value="">Style…</option>
            <option value="p">Paragraph</option>
            <option value="h2">Heading</option>
            <option value="h3">Subheading</option>
        </select>
        <button type="button" class="wys-btn" title="Bold" aria-label="Bold" @mousedown.prevent @click="cmd('bold')"><b>B</b></button>
        <button type="button" class="wys-btn" title="Italic" aria-label="Italic" @mousedown.prevent @click="cmd('italic')"><i>I</i></button>
        <button type="button" class="wys-btn" title="Bulleted list" aria-label="Bulleted list" @mousedown.prevent @click="cmd('insertUnorderedList')">• List</button>
        <button type="button" class="wys-btn" title="Numbered list" aria-label="Numbered list" @mousedown.prevent @click="cmd('insertOrderedList')">1. List</button>
        <button type="button" class="wys-btn" title="Add link" aria-label="Add link" @mousedown.prevent @click="link()">Link</button>
        <button type="button" class="wys-btn" title="Remove link" aria-label="Remove link" @mousedown.prevent @click="cmd('unlink')">Unlink</button>
        <button type="button" class="wys-btn" title="Clear formatting" aria-label="Clear formatting" @mousedown.prevent @click="cmd('removeFormat')">Clear</button>
    </div>
    <div x-ref="area" class="wys-area" :class="source && 'hidden'" contenteditable="true" role="textbox" aria-multiline="true" aria-label="{{ $label ?? 'Content' }}" @input="push()" @blur="push()" @paste="paste($event)"></div>
    <textarea x-ref="src" x-show="source" rows="{{ $rows ?? 8 }}" class="adm-input font-mono !text-xs"
        @if ($isBound) :name="{{ $inputBind }}" x-model="{{ $model }}" @else name="{{ $inputName }}" @endif>{{ $value ?? '' }}</textarea>
    <button type="button" class="mt-1 text-xs font-semibold text-blue underline" @click="toggleSource()" x-text="source ? 'Back to visual editor' : 'Edit HTML source'"></button>
</div>
