<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" href="/favicon.ico" sizes="48x48">
    <link rel="icon" type="image/png" href="/favicon-32.png" sizes="32x32">
    <link rel="icon" type="image/png" href="/icon-192.png" sizes="192x192">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    @foreach (\App\Support\FontPreload::files() as $font)
        <link rel="preload" as="font" type="font/woff2" href="{{ $font }}" crossorigin>
    @endforeach
    @include('seo.head')
    @stack('head')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
@php($modal = str_starts_with((string) old('form_id'), 'modal-') ? substr(old('form_id'), 6) : null)
<body class="overflow-x-clip bg-white font-sans text-ink antialiased" x-data="quoteModal(@js($modal))" @open-quote.window="open($event.detail)" :class="quote && 'overflow-hidden'">
    @include('seo.gtm-body')
    <a href="#main" class="sr-only z-[100] bg-white p-3 text-navy focus:not-sr-only focus:fixed focus:left-2 focus:top-2">Skip to content</a>
    @include('partials.header', ['overlay' => trim($__env->yieldContent('header')) === 'overlay'])
    <main id="main">
        @yield('content')
        @if ($newsletter ?? false) @include('partials.newsletter') @endif
    </main>
    @include('partials.footer')
    @include('partials.bottom-bar')
    @include('partials.quote-modal')
</body>
</html>
