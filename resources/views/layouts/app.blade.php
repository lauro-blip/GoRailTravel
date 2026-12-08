<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', $settings['brand_name'] ?? config('app.name'))</title>
    @hasSection('description')<meta name="description" content="@yield('description')">@endif
    <link rel="canonical" href="{{ url(request()->getPathInfo()) }}">
    @stack('head')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="overflow-x-clip bg-white font-sans text-ink antialiased" x-data="{ quote: false }" @open-quote.window="quote = true" :class="quote && 'overflow-hidden'">
    <a href="#main" class="sr-only z-[100] bg-white p-3 text-navy focus:not-sr-only focus:fixed focus:left-2 focus:top-2">Skip to content</a>
    @include('partials.header', ['overlay' => trim($__env->yieldContent('header')) === 'overlay'])
    <main id="main">
        @yield('content')
    </main>
    @include('partials.footer')
    @include('partials.bottom-bar')
    @include('partials.quote-modal')
</body>
</html>
