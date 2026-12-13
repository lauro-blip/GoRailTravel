{{-- Needs to sit inside an element with x-data="bulkSelect". $url is the POST address; $actions is [value => label] or [group => [value => label]]. --}}
<form id="bulk-form" method="post" action="{{ $url }}" x-show="sel > 0" x-cloak @submit="confirmAction($event)"
      class="sticky bottom-4 z-30 mt-4 flex flex-wrap items-center gap-3 rounded-xl border border-navy/20 bg-navy px-4 py-3 text-sm text-white shadow-2xl">
    @csrf
    <p><b x-text="sel"></b> selected</p>
    <select name="action" required class="rounded-lg border-0 bg-white px-3 py-1.5 text-navy" aria-label="Bulk action">
        <option value="">Choose an action…</option>
        @foreach ($actions as $value => $label)
            @if (is_array($label))
                <optgroup label="{{ $value }}">@foreach ($label as $v => $l)<option value="{{ $v }}">{{ $l }}</option>@endforeach</optgroup>
            @else
                <option value="{{ $value }}">{{ $label }}</option>
            @endif
        @endforeach
    </select>
    <button class="rounded-lg bg-orange px-4 py-1.5 font-semibold text-navy hover:bg-orange-light">Apply</button>
    <button type="button" class="ml-auto underline hover:text-orange" @click="clear()">Clear selection</button>
</form>
