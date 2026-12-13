@extends('admin.layout')
@section('title', 'History')
@section('heading', 'History')
@section('content')
@php
    $badge = ['content' => 'bg-blue-100 text-blue-900', 'enquiry' => 'bg-amber-100 text-amber-900', 'media' => 'bg-purple-100 text-purple-900', 'settings' => 'bg-gray-200 text-gray-800', 'security' => 'bg-red-100 text-red-900', 'website' => 'bg-green-100 text-green-900'];
@endphp
    <p class="mb-4 max-w-3xl text-sm text-muted">Everything that happens on the site: changes made by the team, sign-ins, and what visitors send in. The last 24 hours:
        @forelse ($counts as $cat => $n)<span class="adm-pill {{ $badge[$cat] ?? '' }}">{{ \App\Models\ActivityLog::CATEGORIES[$cat] ?? $cat }} {{ $n }}</span> @empty nothing yet.@endforelse
    </p>
    <form class="mb-4 flex flex-wrap items-end gap-3">
        <label class="adm-label">Search<input class="adm-input" name="q" value="{{ request()->query('q') }}" placeholder="Name, page, enquiry…"></label>
        <label class="adm-label">Type<select class="adm-input" name="category"><option value="">All</option>@foreach (\App\Models\ActivityLog::CATEGORIES as $k => $v)<option value="{{ $k }}" @selected(request()->query('category') === $k)>{{ $v }}</option>@endforeach</select></label>
        <label class="adm-label">Who<select class="adm-input" name="who"><option value="">Everyone</option><option value="website" @selected(request()->query('who') === 'website')>The website (visitors)</option>@foreach ($admins as $id => $name)<option value="{{ $id }}" @selected(request()->query('who') == $id)>{{ $name }}</option>@endforeach</select></label>
        <label class="adm-label">From<input class="adm-input" type="date" name="from" value="{{ request()->query('from') }}"></label>
        <label class="adm-label">To<input class="adm-input" type="date" name="to" value="{{ request()->query('to') }}"></label>
        <button class="adm-btn">Filter</button>
        @if (request()->query())<a class="adm-btn-light" href="{{ route('admin.history.index') }}">Reset</a>@endif
    </form>
    <div class="adm-card overflow-x-auto !p-0">
        <table class="adm-table">
            <thead><tr><th>When</th><th>Who</th><th>Type</th><th>What happened</th><th class="hidden lg:table-cell">IP</th></tr></thead>
            <tbody>
                @forelse ($logs as $log)
                    <tr>
                        <td class="whitespace-nowrap" title="{{ $log->created_at->format('j M Y H:i:s') }}">{{ $log->created_at->diffForHumans() }}<span class="block text-xs text-muted">{{ $log->created_at->format('j M, H:i') }}</span></td>
                        <td class="whitespace-nowrap font-semibold">{{ $log->actor_name ?: 'Website' }}@unless ($log->actor_name)<span class="block text-xs font-normal text-muted">a visitor</span>@endunless</td>
                        <td><span class="adm-pill {{ $badge[$log->category] ?? 'bg-gray-100' }}">{{ \App\Models\ActivityLog::CATEGORIES[$log->category] ?? $log->category }}</span></td>
                        <td class="min-w-[18rem]">
                            @if ($log->subject_url)<a class="text-navy hover:text-blue hover:underline" href="{{ $log->subject_url }}">{{ $log->description }}</a>@else{{ $log->description }}@endif
                            @if ($log->changes)
                                <details class="mt-1 text-xs">
                                    <summary class="cursor-pointer text-blue">See what changed ({{ count($log->changes) }})</summary>
                                    <dl class="mt-2 space-y-1.5 rounded-lg bg-[#f2f4f7] p-3">
                                        @foreach ($log->changes as $field => $change)
                                            <div><dt class="font-semibold text-navy">{{ \Illuminate\Support\Str::headline($field) }}</dt>
                                                <dd class="break-words"><span class="text-red-700 line-through">{{ $change['from'] ?? '' }}</span> <span aria-hidden="true">→</span> <span class="text-green-800">{{ $change['to'] ?? '' }}</span></dd></div>
                                        @endforeach
                                    </dl>
                                </details>
                            @endif
                        </td>
                        <td class="hidden whitespace-nowrap text-xs text-muted lg:table-cell">{{ $log->ip_address }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="!py-8 text-center text-muted">Nothing matches.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $logs->links('admin.pagination') }}</div>
@endsection
