@extends('admin.layout')
@section('title', $config['label'])
@section('actions')
    <form class="flex gap-2"><input class="adm-input !mt-0" name="q" value="{{ request()->query('q') }}" placeholder="Search" aria-label="Search"><button class="adm-btn-light">Search</button></form>
    <a class="adm-btn" href="{{ route('admin.resource.create', $resource) }}">Add new</a>
@endsection
@section('content')
    @if ($sortable)<form id="order-form" method="post" action="{{ route('admin.resource.order', $resource) }}">@csrf @method('put')</form>@endif
    @php($bulkActions = ['Delete' => ['delete' => 'Delete selected']] + (! empty($config['toggles']) ? collect($config['toggles'])->flatMap(fn ($label, $field) => ["Set: {$label}" => ["set:{$field}:1" => "{$label}: Yes", "set:{$field}:0" => "{$label}: No"]])->all() : []))
    <div x-data="bulkSelect" @change="refresh()">
    <div class="adm-card overflow-x-auto">
        <table class="adm-table">
            <thead><tr>
                <th class="w-8"><input type="checkbox" data-select-all @change="toggleAll($event)" aria-label="Select all on this page" class="size-4 accent-blue"></th>
                @if ($sortable)<th>Order</th>@endif
                <th>Name</th>
                @foreach ($config['columns'] ?? [] as $label)<th>{{ $label }}</th>@endforeach
                @foreach ($config['toggles'] ?? [] as $label)<th>{{ $label }}</th>@endforeach
                <th></th>
            </tr></thead>
            <tbody>
                @forelse ($records as $record)
                    <tr>
                        <td><input type="checkbox" name="ids[]" value="{{ $record->id }}" form="bulk-form" aria-label="Select {{ \Illuminate\Support\Str::limit($record->{$config['title']}, 40) }}" class="size-4 accent-blue"></td>
                        @if ($sortable)<td><input form="order-form" class="adm-input !mt-0 !w-20" type="number" min="0" name="order[{{ $record->id }}]" value="{{ $record->sort_order }}" aria-label="Order"></td>@endif
                        <td><a class="font-semibold text-navy hover:text-blue hover:underline" href="{{ route('admin.resource.edit', [$resource, $record->id]) }}">{{ \Illuminate\Support\Str::limit($record->{$config['title']}, 90) }}</a></td>
                        @foreach (array_keys($config['columns'] ?? []) as $column)<td>{{ $record->{$column} }}</td>@endforeach
                        @foreach (array_keys($config['toggles'] ?? []) as $field)
                            <td><form method="post" action="{{ route('admin.resource.toggle', [$resource, $record->id, $field]) }}">@csrf<button class="adm-pill {{ $record->{$field} ? 'bg-green-100 text-green-900 hover:bg-green-200' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}" title="Click to switch">{{ $record->{$field} ? 'Yes' : 'No' }}</button></form></td>
                        @endforeach
                        <td>@if (method_exists($record, 'path') && $record->path())<a class="text-blue underline" href="{{ $record->path() }}" target="_blank">View</a>@endif</td>
                    </tr>
                @empty
                    <tr><td colspan="10">Nothing here yet.</td></tr>
                @endforelse
            </tbody>
        </table>
        @if ($sortable)<button form="order-form" class="adm-btn-light mt-3">Save order</button>@endif
    </div>
    @include('admin.partials.bulk-bar', ['url' => route('admin.resource.bulk', $resource), 'actions' => $bulkActions])
    </div>
    <div class="mt-4">{{ $records->links('admin.pagination') }}</div>
@endsection
