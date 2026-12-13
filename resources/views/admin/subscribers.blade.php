@extends('admin.layout')
@section('title', 'Newsletter')
@section('heading', 'Newsletter sign-ups')
@section('actions')
    <a href="{{ route('admin.subscribers.export') }}" class="adm-btn-light">Export CSV</a>
@endsection

@section('content')
    <div x-data="bulkSelect" @change="refresh()">
    <div class="adm-card mt-4 overflow-x-auto">
        <table class="adm-table">
            <thead><tr><th class="w-8"><input type="checkbox" data-select-all @change="toggleAll($event)" aria-label="Select all on this page" class="size-4 accent-blue"></th><th>Email</th><th>Signed up</th><th>Page</th><th></th></tr></thead>
            <tbody>
                @forelse ($subscribers as $subscriber)
                    <tr>
                        <td><input type="checkbox" name="ids[]" value="{{ $subscriber->id }}" form="bulk-form" aria-label="Select {{ $subscriber->email }}" class="size-4 accent-blue"></td>
                        <td>{{ $subscriber->email }}</td>
                        <td>{{ $subscriber->created_at->format('j M Y H:i') }}</td>
                        <td class="break-all">{{ $subscriber->page_url }}</td>
                        <td>
                            <form method="post" action="{{ route('admin.subscribers.destroy', $subscriber) }}" onsubmit="return confirm('Remove this address?')">
                                @csrf @method('DELETE')
                                <button class="adm-btn-light">Remove</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5">No sign-ups yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('admin.partials.bulk-bar', ['url' => route('admin.subscribers.bulk'), 'actions' => ['delete' => 'Remove selected']])
    </div>
    <div class="mt-4">{{ $subscribers->links('admin.pagination') }}</div>
@endsection
