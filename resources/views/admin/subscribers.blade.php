@extends('admin.layout')
@section('title', 'Newsletter')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-bold text-navy">Newsletter sign-ups</h1>
        <a href="{{ route('admin.subscribers.export') }}" class="adm-btn-light">Export CSV</a>
    </div>
    <div class="adm-card mt-4 overflow-x-auto">
        <table class="adm-table">
            <thead><tr><th>Email</th><th>Signed up</th><th>Page</th><th></th></tr></thead>
            <tbody>
                @forelse ($subscribers as $subscriber)
                    <tr>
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
                    <tr><td colspan="4">No sign-ups yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $subscribers->links() }}</div>
@endsection
