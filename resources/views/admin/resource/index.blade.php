@extends('admin.layout')
@section('title', $config['label'])
@section('content')
    <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
        <h1 class="text-2xl font-bold text-navy">{{ $config['label'] }}</h1>
        <div class="flex gap-2">
            <form class="flex gap-2"><input class="adm-input !mt-0" name="q" value="{{ request()->query('q') }}" placeholder="Search" aria-label="Search"><button class="adm-btn-light">Search</button></form>
            <a class="adm-btn" href="{{ route('admin.resource.create', $resource) }}">Add new</a>
        </div>
    </div>
    @if ($sortable)<form id="order-form" method="post" action="{{ route('admin.resource.order', $resource) }}">@csrf @method('put')</form>@endif
    <div class="adm-card overflow-x-auto">
        <table class="adm-table">
            <thead><tr>
                @if ($sortable)<th>Order</th>@endif
                <th>Name</th>
                @foreach ($config['columns'] ?? [] as $label)<th>{{ $label }}</th>@endforeach
                @foreach ($config['toggles'] ?? [] as $label)<th>{{ $label }}</th>@endforeach
                <th></th>
            </tr></thead>
            <tbody>
                @forelse ($records as $record)
                    <tr>
                        @if ($sortable)<td><input form="order-form" class="adm-input !mt-0 !w-20" type="number" min="0" name="order[{{ $record->id }}]" value="{{ $record->sort_order }}" aria-label="Order"></td>@endif
                        <td><a class="font-semibold text-blue underline" href="{{ route('admin.resource.edit', [$resource, $record->id]) }}">{{ \Illuminate\Support\Str::limit($record->{$config['title']}, 90) }}</a></td>
                        @foreach (array_keys($config['columns'] ?? []) as $column)<td>{{ $record->{$column} }}</td>@endforeach
                        @foreach (array_keys($config['toggles'] ?? []) as $field)
                            <td><form method="post" action="{{ route('admin.resource.toggle', [$resource, $record->id, $field]) }}">@csrf<button class="adm-btn-light">{{ $record->{$field} ? 'Yes' : 'No' }}</button></form></td>
                        @endforeach
                        <td>@if (method_exists($record, 'path') && $record->path())<a class="text-blue underline" href="{{ $record->path() }}" target="_blank">View</a>@endif</td>
                    </tr>
                @empty
                    <tr><td colspan="9">Nothing here yet.</td></tr>
                @endforelse
            </tbody>
        </table>
        @if ($sortable)<button form="order-form" class="adm-btn-light mt-3">Save order</button>@endif
    </div>
    <div class="mt-4">{{ $records->links() }}</div>
@endsection
