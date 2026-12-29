<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" href="/favicon.ico" sizes="48x48">
    <link rel="icon" type="image/png" href="/favicon-32.png" sizes="32x32">
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Admin') · Go Rail Travel admin</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#f2f4f7] font-sans text-ink" x-data="{ nav: false }">
@php
    $me = auth('admin')->user();
    $resources = \App\Support\AdminResources::all();
    $res = fn (string $key) => ['admin.resource.index', ['resource' => $key], $resources[$key]['label'] ?? ucfirst($key), 'res-'.$key, 'resource:'.$key];

    // Sidebar sections. Resources not listed below are added to "Website" so nothing in the admin is ever unreachable.
    $sections = [
        'overview' => ['Overview', [
            ['admin.dashboard', [], 'Dashboard', 'dashboard', 'route:admin.dashboard'],
            ['admin.enquiries.index', [], 'Enquiries', 'enquiries', 'route:admin.enquiries.*'],
            ['admin.subscribers.index', [], 'Newsletter', 'newsletter', 'route:admin.subscribers.*'],
            ['admin.history.index', [], 'History', 'history', 'route:admin.history.*'],
        ]],
        'tours' => ['Tours', array_map($res, array_values(array_filter(['packages', 'regions', 'countries', 'cities', 'styles'], fn ($k) => isset($resources[$k]))))],
        'stories' => ['Stories', array_map($res, array_values(array_filter(['posts', 'testimonials', 'claims', 'faqs'], fn ($k) => isset($resources[$k]))))],
        'website' => ['Website', []],
        'settings' => ['Settings', [
            ['admin.settings.edit', [], 'Settings', 'settings', 'route:admin.settings.edit'],
            ['admin.trust.edit', [], 'Trust & tracking', 'trust', 'route:admin.trust.*'],
            ['admin.ghl.edit', [], 'GoHighLevel', 'ghl', 'route:admin.ghl.*'],
            ['admin.sheets.edit', [], 'Google Sheet', 'sheets', 'route:admin.sheets.*'],
            ['admin.users.index', [], 'Admin users', 'users', 'route:admin.users.*'],
        ]],
    ];
    $placed = collect($sections['tours'][1])->merge($sections['stories'][1])->map(fn ($l) => $l[3])->all();
    $website = [];
    foreach (['pages', 'offers', 'gallery', 'partners'] as $k) {
        if (isset($resources[$k])) { $website[] = $res($k); }
    }
    $website[] = ['admin.menus.index', [], 'Menus', 'res-menus', 'route:admin.menus.*'];
    $website[] = ['admin.media.index', [], 'Media', 'media', 'route:admin.media.*'];
    foreach ($resources as $k => $r) {
        if (! in_array('res-'.$k, $placed, true) && ! in_array('res-'.$k, array_column($website, 3), true)) { $website[] = $res($k); }
    }
    $sections['website'][1] = $website;

    // Editors work on content only: no customer data, settings, history or other admins.
    if (! (auth('admin')->user()?->isAdmin() ?? true)) {
        $sections['overview'][1] = [$sections['overview'][1][0]];
        $sections['settings'] = ['Account', [['admin.settings.edit', [], 'My account', 'settings', 'route:admin.settings.edit']]];
    }

    $isOn = function (string $match) {
        [$type, $value] = explode(':', $match, 2);
        if ($type === 'resource') {
            return request()->route('resource') === $value;
        }

        return request()->routeIs($value);
    };

    // Thin-line icons (24px grid), one per screen.
    $paths = [
        'dashboard' => '<rect x="3.5" y="3.5" width="7" height="8" rx="1.2"/><rect x="13.5" y="3.5" width="7" height="5" rx="1.2"/><rect x="13.5" y="11.5" width="7" height="9" rx="1.2"/><rect x="3.5" y="14.5" width="7" height="6" rx="1.2"/>',
        'enquiries' => '<path d="M21.5 12.5h-5.5l-1.8 2.6h-4.4L8 12.5H2.5"/><path d="M5.6 5.2 2.5 12.5v5.8a1.8 1.8 0 0 0 1.8 1.8h15.4a1.8 1.8 0 0 0 1.8-1.8v-5.8l-3.1-7.3a1.8 1.8 0 0 0-1.6-1.2H7.2a1.8 1.8 0 0 0-1.6 1.2z"/>',
        'history' => '<circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/>',
        'newsletter' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3.5 7 8.5 6 8.5-6"/>',
        'res-pages' => '<path d="M14 3.5H6.8A1.8 1.8 0 0 0 5 5.3v13.4a1.8 1.8 0 0 0 1.8 1.8h10.4a1.8 1.8 0 0 0 1.8-1.8V8.5z"/><path d="M14 3.5v5h5M8.5 12.5h7M8.5 16h4.5"/>',
        'res-menus' => '<path d="M4 6.5h16M4 12h16M4 17.5h10"/>',
        'res-offers' => '<path d="M20 12.5 12.5 20a1.8 1.8 0 0 1-2.5 0L3.5 13.5V4.5a1 1 0 0 1 1-1h9z"/><circle cx="8" cy="8" r="1.2"/>',
        'res-gallery' => '<rect x="3.5" y="4" width="17" height="16" rx="1.8"/><circle cx="9" cy="9.5" r="1.8"/><path d="m20.5 15.5-4.2-4.2a1.6 1.6 0 0 0-2.3 0L5.5 20"/>',
        'media' => '<rect x="3.5" y="4" width="17" height="16" rx="1.8"/><circle cx="9" cy="9.5" r="1.8"/><path d="m20.5 15.5-4.2-4.2a1.6 1.6 0 0 0-2.3 0L5.5 20"/>',
        'res-partners' => '<path d="M15.5 20.5v-1.8a3.7 3.7 0 0 0-3.7-3.7H6.2a3.7 3.7 0 0 0-3.7 3.7v1.8"/><circle cx="9" cy="7.7" r="3.6"/><path d="M21.5 20.5v-1.8a3.7 3.7 0 0 0-2.8-3.6M15.6 4.2a3.6 3.6 0 0 1 0 7"/>',
        'res-packages' => '<rect x="3.5" y="7.5" width="17" height="12.5" rx="1.8"/><path d="M8.5 7.5V5.6a1.6 1.6 0 0 1 1.6-1.6h3.8a1.6 1.6 0 0 1 1.6 1.6v1.9M3.5 13h17"/>',
        'res-regions' => '<circle cx="12" cy="12" r="8.5"/><path d="m15.2 8.8-1.9 4.5-4.5 1.9 1.9-4.5z"/>',
        'res-countries' => '<path d="M12 20.5s6.5-5.8 6.5-10.3a6.5 6.5 0 0 0-13 0c0 4.5 6.5 10.3 6.5 10.3z"/><circle cx="12" cy="10.2" r="2.3"/>',
        'res-cities' => '<path d="M4 20.5V9.5l5-3v14M9 20.5V4.5l6 2v14M15 20.5v-9l5 1.5v7.5M3 20.5h18"/>',
        'res-styles' => '<path d="m12 3.5 2.6 5.3 5.9.9-4.3 4.1 1 5.8L12 16.9l-5.2 2.7 1-5.8-4.3-4.1 5.9-.9z"/>',
        'res-posts' => '<path d="M2.5 4.5h5.8A3.7 3.7 0 0 1 12 8.2v12.3a2.8 2.8 0 0 0-2.8-2.8H2.5z"/><path d="M21.5 4.5h-5.8A3.7 3.7 0 0 0 12 8.2v12.3a2.8 2.8 0 0 1 2.8-2.8h6.7z"/>',
        'res-testimonials' => '<path d="M20.5 14.5a1.8 1.8 0 0 1-1.8 1.8H8l-4.5 4V5.3a1.8 1.8 0 0 1 1.8-1.8h13.4a1.8 1.8 0 0 1 1.8 1.8z"/><path d="M8.5 9.5h7M8.5 12.5h4"/>',
        'res-claims' => '<path d="M4 20.5h16M7 20.5v-7M12 20.5v-12M17 20.5v-9"/>',
        'res-faqs' => '<circle cx="12" cy="12" r="8.5"/><path d="M9.6 9.3a2.5 2.5 0 1 1 3.4 2.3c-.6.3-1 .8-1 1.5v.5M12 16.8h.01"/>',
        'res-redirects' => '<path d="M4 12h13M13 7l5 5-5 5"/>',
        'settings' => '<path d="M4 20.5v-6.5M4 10V3.5M12 20.5V12M12 8V3.5M20 20.5V16M20 12V3.5M1.8 14h4.4M9.8 8h4.4M17.8 16h4.4"/>',
        'trust' => '<path d="M12 21s7.5-3.6 7.5-9.4V5.4L12 2.6 4.5 5.4v6.2C4.5 17.4 12 21 12 21z"/><path d="m9 11.8 2.1 2.1 3.9-3.9"/>',
        'ghl' => '<path d="M10 13.5a4.6 4.6 0 0 0 6.9.5l2.8-2.8a4.6 4.6 0 0 0-6.5-6.5l-1.6 1.6"/><path d="M14 10.5a4.6 4.6 0 0 0-6.9-.5l-2.8 2.8a4.6 4.6 0 0 0 6.5 6.5l1.6-1.6"/>',
        'sheets' => '<rect x="3.5" y="3.5" width="17" height="17" rx="1.8"/><path d="M3.5 9.2h17M3.5 14.8h17M9.2 3.5v17"/>',
        'users' => '<path d="M15.5 20.5v-1.8a3.7 3.7 0 0 0-3.7-3.7H6.2a3.7 3.7 0 0 0-3.7 3.7v1.8"/><circle cx="9" cy="7.7" r="3.6"/><path d="M21.5 20.5v-1.8a3.7 3.7 0 0 0-2.8-3.6M15.6 4.2a3.6 3.6 0 0 1 0 7"/>',
        'site' => '<path d="M14.5 3.5h6v6M10 14 20.5 3.5M18 13.5v5.2a1.8 1.8 0 0 1-1.8 1.8H5.3a1.8 1.8 0 0 1-1.8-1.8V7.8A1.8 1.8 0 0 1 5.3 6h5.2"/>',
        'logout' => '<path d="M9 20.5H5.3a1.8 1.8 0 0 1-1.8-1.8V5.3a1.8 1.8 0 0 1 1.8-1.8H9M15.5 16.5 20 12l-4.5-4.5M20 12H9"/>',
    ];
    $ico = fn (string $k) => '<svg class="size-[18px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.($paths[$k] ?? '<circle cx="12" cy="12" r="3"/>').'</svg>';
@endphp
@auth('admin')
<div class="min-h-screen lg:flex">
    <aside class="sticky top-0 z-40 bg-navy text-white lg:static lg:min-h-screen lg:w-60 lg:shrink-0">
        <div class="flex items-center justify-between px-4 py-2.5 lg:block lg:py-4">
            <a href="{{ route('admin.dashboard') }}" class="block font-display text-2xl font-bold leading-none">Go Rail Travel<span class="mt-1 block font-condensed text-xs font-semibold uppercase tracking-[0.2em] text-orange">Admin</span></a>
            <button class="grid size-11 place-items-center rounded-lg hover:bg-white/10 lg:hidden" @click="nav = ! nav" :aria-expanded="nav" aria-controls="admin-nav" aria-label="Menu"><x-icon name="menu" /></button>
        </div>
        <nav id="admin-nav" class="hidden px-2 pb-4 max-lg:absolute max-lg:inset-x-0 max-lg:top-full max-lg:max-h-[calc(100vh-4rem)] max-lg:overflow-y-auto max-lg:bg-navy max-lg:shadow-2xl lg:block" :class="{ '!block': nav }" aria-label="Admin">
            {{-- Collapsible sections: the one you are in is always open; the others remember open/closed in this browser. --}}
            @foreach ($sections as $gk => [$gLabel, $gLinks])
                @php
                    $gActive = collect($gLinks)->contains(fn ($l) => $isOn($l[4]));
                    $gStart = $gActive ? 'true' : "(() => { try { const v = localStorage.getItem('adm-nav-{$gk}'); return v === null ? ".($gk === 'overview' ? 'true' : 'false')." : v === '1'; } catch (e) { return true; } })()";
                @endphp
                @continue(! count($gLinks))
                <div class="mt-1 first:mt-0" x-data="{ open: {{ $gStart }} }" x-init="$watch('open', (v) => { try { localStorage.setItem('adm-nav-{{ $gk }}', v ? '1' : '0'); } catch (e) {} })">
                    <button type="button" class="flex w-full items-center justify-between rounded-lg px-3 pb-1.5 pt-3 text-[11px] font-semibold uppercase tracking-[0.16em] hover:text-white/90 {{ $gActive ? 'text-orange' : 'text-white/55' }}" @click="open = ! open" :aria-expanded="open" aria-controls="adm-g-{{ $gk }}">
                        <span>{{ $gLabel }}</span>
                        <svg class="size-3.5 transition-transform" :class="open ? 'rotate-180' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                    </button>
                    <div id="adm-g-{{ $gk }}" x-show="open" @unless ($gActive) x-cloak @endunless>
                        @foreach ($gLinks as [$route, $params, $label, $icon, $match])
                            @php($on = $isOn($match))
                            <a href="{{ route($route, $params) }}" class="group flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm hover:bg-white/10 lg:py-1.5 {{ $on ? 'bg-white/15 font-semibold' : 'text-white/90' }}" @if ($on) aria-current="page" @endif><span class="{{ $on ? 'text-orange' : 'text-white/60 group-hover:text-white' }}">{!! $ico($icon) !!}</span>{{ $label }}</a>
                        @endforeach
                    </div>
                </div>
            @endforeach
            <div class="mt-3 border-t border-white/10 pt-2"></div>
            <a href="/" target="_blank" rel="noopener" class="group flex items-center gap-3 rounded-lg px-3 py-3 text-sm text-white/85 hover:bg-white/10 lg:py-2"><span class="text-white/60 group-hover:text-white">{!! $ico('site') !!}</span>View site</a>
            @if ($me)<p class="mt-3 truncate border-t border-white/10 px-3 pt-3 text-xs text-white/70" title="{{ $me->email }}">{{ $me->name }}</p>@endif
            <form method="post" action="{{ route('admin.logout') }}">@csrf<button class="group mt-1 flex w-full items-center gap-3 rounded-lg px-3 py-3 text-left text-sm text-white/85 hover:bg-white/10 lg:py-2"><span class="text-white/60 group-hover:text-white">{!! $ico('logout') !!}</span>Log out</button></form>
        </nav>
    </aside>

    <main class="min-w-0 flex-1 p-4 sm:p-8">
        <header class="mb-6 flex flex-wrap items-center justify-between gap-3">
            <h1 class="font-display text-[32px] font-bold leading-tight text-navy">{{ trim($__env->yieldContent('heading')) ?: trim($__env->yieldContent('title')) }}</h1>
            <div class="flex flex-wrap items-center gap-2">@yield('actions')</div>
        </header>
        @if (session('status'))<p class="mb-4 rounded-lg border border-green-300 bg-green-50 p-3 text-sm text-green-900" role="status">{{ session('status') }}</p>@endif
        @if ($errors->any())
            <div class="mb-4 rounded-lg border border-red-300 bg-red-50 p-3 text-sm text-red-900" role="alert">
                <ul class="list-disc pl-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif
        @yield('content')
    </main>
</div>
@else
    <main class="flex min-h-screen items-center justify-center bg-navy p-4">
        <div class="w-full max-w-sm">
            @if ($errors->any())
                <div class="mb-3 rounded-lg border border-red-300 bg-red-50 p-3 text-sm text-red-900" role="alert"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
            @endif
            @yield('content')
        </div>
    </main>
@endauth
</body>
</html>
