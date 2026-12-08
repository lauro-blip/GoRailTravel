@if (preg_match('/^GTM-[A-Z0-9]+$/', (string) ($settings['gtm_id'] ?? '')))
    <noscript><iframe src="https://www.googletagmanager.com/ns.html?id={{ $settings['gtm_id'] }}" height="0" width="0" style="display:none;visibility:hidden" title="Google Tag Manager"></iframe></noscript>
@endif
