@extends('admin.layout')
@section('title', 'Dashboard')
@section('heading', 'Dashboard')

@section('actions')
    <div class="inline-flex overflow-hidden rounded-full border border-black/10 bg-white text-sm" role="group" aria-label="Period">
        @foreach ($ranges as $r)
            <a href="{{ route('admin.dashboard', ['range' => $r]) }}" class="px-4 py-2 {{ $range === $r ? 'bg-navy text-white' : 'text-navy hover:bg-[#f2f4f7]' }}" @if ($range === $r) aria-current="true" @endif>{{ $r }} days</a>
        @endforeach
    </div>
@endsection

@section('content')
@php
    $delta = function (int $now, int $before) {
        if ($before === 0) { return $now > 0 ? ['+'.$now.' new', 'up'] : [null, null]; }
        $p = round(($now - $before) / $before * 100);

        return [($p >= 0 ? '+' : '').$p.'% vs previous', $p >= 0 ? 'up' : 'down'];
    };
    [$dTotal, $dTotalDir] = $delta($total, $prevTotal);
    [$dPaid, $dPaidDir] = $delta($paidCount, $prevPaid);
    $attention = $stale + $failedSync;
    $card = 'rounded-xl border border-black/10 bg-white p-4 shadow-sm sm:p-5';
    $pill = ['new' => 'bg-amber-100 text-amber-900', 'contacted' => 'bg-blue-100 text-blue-900', 'quoted' => 'bg-indigo-100 text-indigo-900', 'won' => 'bg-green-100 text-green-900', 'lost' => 'bg-red-100 text-red-900'];
@endphp

@if ($attention > 0)
    <div class="mb-6 rounded-xl border border-amber-300 bg-amber-50 p-4 text-sm text-amber-950" role="status">
        <p class="font-semibold">Needs your attention</p>
        <ul class="mt-2 space-y-1">
            @if ($stale > 0)<li>{{ $stale }} new {{ \Illuminate\Support\Str::plural('enquiry', $stale) }} {{ $stale === 1 ? 'has' : 'have' }} waited more than 24 hours. <a class="underline" href="{{ route('admin.enquiries.index', ['stale' => 1]) }}">Open {{ $stale === 1 ? 'it' : 'them' }}</a></li>@endif
            @if ($failedSync > 0)<li>{{ $failedSync }} {{ \Illuminate\Support\Str::plural('enquiry', $failedSync) }} failed to sync to GoHighLevel or the Google Sheet. <a class="underline" href="{{ route('admin.enquiries.index', ['sync' => 'failed']) }}">Review and retry</a></li>@endif
        </ul>
    </div>
@endif

{{-- Key numbers --}}
<div class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
    <div class="{{ $card }}">
        <p class="text-sm text-muted">Enquiries, last {{ $range }} days</p>
        <p class="font-display text-4xl font-bold text-navy sm:text-5xl">{{ $total }}</p>
        @if ($dTotal)<p class="mt-1 text-sm {{ $dTotalDir === 'up' ? 'text-green-700' : 'text-red-700' }}">{{ $dTotal }}</p>@endif
    </div>
    <a href="{{ route('admin.enquiries.index', ['status' => 'new']) }}" class="{{ $card }} hover:border-blue">
        <p class="text-sm text-muted">New, not yet actioned</p>
        <p class="font-display text-4xl font-bold text-navy sm:text-5xl">{{ $newCount }}</p>
        <p class="mt-1 text-sm text-muted">Open the inbox &rarr;</p>
    </a>
    <div class="{{ $card }}">
        <p class="text-sm text-muted">From paid ads</p>
        <p class="font-display text-4xl font-bold text-navy sm:text-5xl">{{ $paidCount }}</p>
        <p class="mt-1 text-sm {{ $dPaid ? ($dPaidDir === 'up' ? 'text-green-700' : 'text-red-700') : 'text-muted' }}">{{ $dPaid ?: ($total ? round($paidCount / $total * 100).'% of enquiries' : 'No enquiries yet') }}</p>
    </div>
    <div class="{{ $card }}">
        <p class="text-sm text-muted">Won</p>
        <p class="font-display text-4xl font-bold text-navy sm:text-5xl">{{ $won }}</p>
        <p class="mt-1 text-sm text-muted">{{ $winRate }}% of enquiries in this period</p>
    </div>
</div>

{{-- Chart and pipeline --}}
<div class="mt-6 grid gap-6 lg:grid-cols-3">
    <section class="{{ $card }} min-w-0 lg:col-span-2" aria-labelledby="chart-h">
        <h2 id="chart-h" class="font-display text-2xl font-bold text-navy">Enquiries per day</h2>
        @if ($total === 0)
            <p class="py-10 text-center text-muted">No enquiries in this period yet.</p>
        @else
            @php($n = $days->count())
            @php($bw = 600 / $n)
            <svg viewBox="0 0 600 170" class="mt-3 w-full" role="img" aria-label="Bar chart of enquiries per day">
                @foreach ([0.25, 0.5, 0.75, 1] as $g)<line x1="0" x2="600" y1="{{ 140 - 120 * $g }}" y2="{{ 140 - 120 * $g }}" stroke="#e5e7eb" stroke-width="1"/>@endforeach
                @foreach ($days->values() as $i => $d)
                    @php($h = $d['count'] ? max(3, 120 * $d['count'] / $maxDay) : 0)
                    <rect x="{{ $i * $bw + $bw * 0.15 }}" y="{{ 140 - $h }}" width="{{ $bw * 0.7 }}" height="{{ $h }}" rx="2" fill="#0c589d"><title>{{ $d['label'] }}: {{ $d['count'] }}</title></rect>
                @endforeach
                <text x="0" y="162" font-size="14" fill="#6b7280">{{ $days->first()['label'] }}</text>
                <text x="600" y="162" font-size="14" fill="#6b7280" text-anchor="end">{{ $days->last()['label'] }}</text>
                <text x="600" y="14" font-size="14" fill="#6b7280" text-anchor="end">max {{ $maxDay }} / day</text>
            </svg>
        @endif
    </section>

    <section class="{{ $card }}" aria-labelledby="funnel-h">
        <h2 id="funnel-h" class="font-display text-2xl font-bold text-navy">Pipeline</h2>
        <ul class="mt-3 space-y-3 text-sm">
            @foreach ($statuses as $s => $c)
                <li>
                    <div class="flex justify-between"><a class="capitalize text-blue underline" href="{{ route('admin.enquiries.index', ['status' => $s]) }}">{{ $s }}</a><span>{{ $c }}</span></div>
                    <div class="mt-1 h-2 rounded-full bg-[#eef1f5]"><div class="h-2 rounded-full {{ $s === 'won' ? 'bg-green-600' : ($s === 'lost' ? 'bg-red-400' : 'bg-blue') }}" style="width: {{ $total ? round($c / $total * 100) : 0 }}%"></div></div>
                </li>
            @endforeach
        </ul>
    </section>
</div>

{{-- Breakdowns --}}
<div class="mt-6 grid gap-6 md:grid-cols-2 xl:grid-cols-4">
    @foreach ([['Where they came from', $bySource, 'Source / medium (latest touch)'], ['Campaigns', $byCampaign, 'utm_campaign'], ['Forms', $byForm, 'Which form was used'], ['Popular journeys', $byPackage, 'Enquiries naming a package']] as [$title, $rows, $hint])
        <section class="{{ $card }}">
            <h2 class="font-display text-xl font-bold text-navy">{{ $title }}</h2>
            <p class="text-xs text-muted">{{ $hint }}</p>
            @if ($rows->isEmpty())
                <p class="mt-4 text-sm text-muted">Nothing yet.</p>
            @else
                @php($mx = max(1, $rows->max()))
                <ul class="mt-3 space-y-2.5 text-sm">
                    @foreach ($rows as $label => $c)
                        <li>
                            <div class="flex justify-between gap-3"><span class="truncate" title="{{ $label }}">{{ $label }}</span><b>{{ $c }}</b></div>
                            <div class="mt-1 h-1.5 rounded-full bg-[#eef1f5]"><div class="h-1.5 rounded-full bg-orange" style="width: {{ round($c / $mx * 100) }}%"></div></div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    @endforeach
</div>

{{-- What is happening on the site --}}
<section class="mt-6" aria-labelledby="activity-h">
    <div class="mb-3 flex items-end justify-between"><h2 id="activity-h" class="font-display text-3xl font-bold text-navy">Recent activity</h2><a class="text-sm text-blue underline" href="{{ route('admin.history.index') }}">Full history</a></div>
    <ul class="divide-y divide-black/10 rounded-xl border border-black/10 bg-white text-sm shadow-sm">
        @php($dot = ['content' => 'bg-blue', 'enquiry' => 'bg-amber-500', 'media' => 'bg-purple-500', 'settings' => 'bg-gray-500', 'security' => 'bg-red-500', 'website' => 'bg-green-600'])
        @forelse ($activity as $log)
            <li class="flex items-start gap-3 p-3">
                <span class="mt-1.5 size-2.5 flex-none rounded-full {{ $dot[$log->category] ?? 'bg-gray-400' }}" aria-hidden="true"></span>
                <p class="min-w-0 flex-1"><b>{{ $log->actor_name ?: 'Website' }}</b> · @if ($log->subject_url)<a class="hover:text-blue hover:underline" href="{{ $log->subject_url }}">{{ $log->description }}</a>@else{{ $log->description }}@endif</p>
                <time class="flex-none whitespace-nowrap text-xs text-muted" datetime="{{ $log->created_at->toIso8601String() }}" title="{{ $log->created_at->format('j M Y H:i') }}">{{ $log->created_at->diffForHumans() }}</time>
            </li>
        @empty
            <li class="p-6 text-center text-muted">Nothing has happened yet. Changes and visitor activity will appear here.</li>
        @endforelse
    </ul>
</section>

<div class="mt-6 grid gap-6 xl:grid-cols-3">
    <section class="min-w-0 xl:col-span-2" aria-labelledby="recent-h">
        <div class="mb-3 flex items-end justify-between"><h2 id="recent-h" class="font-display text-3xl font-bold text-navy">Recent enquiries</h2><a class="text-sm text-blue underline" href="{{ route('admin.enquiries.index') }}">View all</a></div>
        <div class="overflow-x-auto rounded-xl border border-black/10 bg-white shadow-sm">
            <table class="adm-table">
                <thead><tr><th>When</th><th>Name</th><th class="hidden sm:table-cell">Form</th><th class="hidden md:table-cell">Source</th><th>Status</th></tr></thead>
                <tbody>
                @forelse ($recent as $e)
                    <tr>
                        <td class="whitespace-nowrap" title="{{ $e->created_at->format('d M Y H:i') }}">{{ $e->created_at->diffForHumans() }}</td>
                        <td><a class="font-semibold text-blue underline" href="{{ route('admin.enquiries.show', $e) }}">{{ $e->first_name }} {{ $e->last_name }}</a><span class="block text-xs text-muted">{{ $e->package?->title ?: $e->email }}</span></td>
                        <td class="hidden sm:table-cell">{{ \App\Support\Enquiries::FORMS[$e->form] ?? $e->form }}</td>
                        <td class="hidden md:table-cell">{{ \App\Http\Controllers\Admin\DashboardController::sourceLabel($e) }}</td>
                        <td><span class="adm-pill {{ $pill[$e->status] ?? 'bg-gray-100' }}">{{ $e->status }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="!py-6 text-center text-muted">No enquiries yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="min-w-0" aria-labelledby="setup-h">
        <h2 id="setup-h" class="mb-3 font-display text-3xl font-bold text-navy">Site health</h2>
        <ul class="divide-y divide-black/10 rounded-xl border border-black/10 bg-white text-sm shadow-sm">
            @foreach ($checks as $c)
                <li class="flex items-start gap-3 p-3">
                    <span class="mt-0.5 inline-grid size-5 flex-none place-items-center rounded-full text-xs font-bold {{ $c['ok'] ? 'bg-green-100 text-green-800' : 'bg-amber-100 text-amber-900' }}" aria-hidden="true">{{ $c['ok'] ? '✓' : '!' }}</span>
                    <div class="min-w-0">
                        <p class="{{ $c['ok'] ? '' : 'font-semibold' }}">{{ $c['label'] }}<span class="sr-only">: {{ $c['ok'] ? 'done' : 'needs attention' }}</span></p>
                        @unless ($c['ok'])<p class="text-muted">{{ $c['hint'] }} @if ($c['url'])<a class="text-blue underline" href="{{ $c['url'] }}">Fix</a>@endif</p>@endunless
                    </div>
                </li>
            @endforeach
            <li class="flex items-start gap-3 p-3">
                <span class="mt-0.5 inline-grid size-5 flex-none place-items-center rounded-full bg-green-100 text-xs font-bold text-green-800" aria-hidden="true">✓</span>
                <p>{{ $publishedPackages }} published {{ \Illuminate\Support\Str::plural('package', $publishedPackages) }}</p>
            </li>
        </ul>
        <div class="mt-4 flex flex-wrap gap-2">
            <a class="adm-btn-light" href="{{ route('admin.resource.create', 'packages') }}">New package</a>
            <a class="adm-btn-light" href="{{ route('admin.resource.index', 'posts') }}">Blog</a>
            <a class="adm-btn-light" href="/" target="_blank" rel="noopener">View site</a>
        </div>
    </section>
</div>
@endsection
