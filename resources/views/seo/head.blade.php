@php
    $brand = $settings['brand_name'] ?? config('app.name');
    $meta = $seo ?? [];
    // Blade has already escaped section text; decode it so the tags below do not escape it twice.
    $section = fn (string $name) => html_entity_decode(trim($__env->yieldContent($name)), ENT_QUOTES);
    $title = $meta['title'] ?? ($section('title') ?: $brand);
    $description = $meta['description'] ?? $section('description');
    $canonical = $meta['canonical'] ?? rtrim(url(request()->getPathInfo()), '/').'/';
    $image = $meta['image'] ?? ($settings['logo'] ?? null);
    $organisation = array_filter([
        '@context' => 'https://schema.org', '@type' => 'TravelAgency', 'name' => $brand, 'url' => url('/').'/',
        'logo' => isset($settings['logo']) ? url($settings['logo']) : null,
        'telephone' => $settings['phone'] ?? null, 'email' => $settings['email'] ?? null,
        'sameAs' => array_values(array_filter([$settings['facebook_url'] ?? null])),
    ]);
    $gtm = preg_match('/^GTM-[A-Z0-9]+$/', (string) ($settings['gtm_id'] ?? '')) ? $settings['gtm_id'] : null;
    $adsId = preg_match('/^AW-[0-9]+$/', (string) ($settings['google_ads_id'] ?? '')) ? $settings['google_ads_id'] : null;
    $pixel = preg_match('/^[0-9]{6,20}$/', (string) ($settings['meta_pixel_id'] ?? '')) ? $settings['meta_pixel_id'] : null;
    $clarity = preg_match('/^[a-z0-9]{6,20}$/i', (string) ($settings['clarity_id'] ?? '')) ? $settings['clarity_id'] : null;
@endphp
    <title>{{ $title }}</title>
    @if ($description)<meta name="description" content="{{ $description }}">@endif
    <link rel="canonical" href="{{ $canonical }}">
    @if ($meta['noindex'] ?? false)<meta name="robots" content="noindex, nofollow">@endif
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ $brand }}">
    <meta property="og:title" content="{{ $title }}">
    @if ($description)<meta property="og:description" content="{{ $description }}">@endif
    <meta property="og:url" content="{{ $canonical }}">
    @if ($image)<meta property="og:image" content="{{ url($image) }}">@endif
    <meta name="twitter:card" content="{{ $image ? 'summary_large_image' : 'summary' }}">
    @foreach ([$organisation, ...($meta['jsonld'] ?? [])] as $schema)
        <script type="application/ld+json">{!! json_encode($schema, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
    @endforeach
    @if ($gtm)
        <script>window.dataLayer = window.dataLayer || [];</script>
        @if (session('enquiry'))
            <script>window.dataLayer.push(@js(['event' => 'enquiry_submitted', 'form_type' => session('enquiry.form'), 'package' => session('enquiry.package')]));</script>
        @endif
        <script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s);j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','{{ $gtm }}');</script>
    @endif

    @if ($adsId)
        <script async src="https://www.googletagmanager.com/gtag/js?id={{ $adsId }}"></script>
        <script>window.dataLayer = window.dataLayer || [];function gtag(){dataLayer.push(arguments);}gtag('js', new Date());gtag('config', '{{ $adsId }}');</script>
    @endif
    @if ($pixel)
        <script>!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');fbq('init','{{ $pixel }}');fbq('track','PageView');@if (session('enquiry'))fbq('track','Lead');@endif</script>
    @endif
    @if ($clarity)
        <script>(function(c,l,a,r,i,t,y){c[a]=c[a]||function(){(c[a].q=c[a].q||[]).push(arguments)};t=l.createElement(r);t.async=1;t.src="https://www.clarity.ms/tag/"+i;y=l.getElementsByTagName(r)[0];y.parentNode.insertBefore(t,y);})(window,document,"clarity","script","{{ $clarity }}");</script>
    @endif
