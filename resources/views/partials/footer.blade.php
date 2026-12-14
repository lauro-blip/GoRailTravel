<footer class="bg-navy text-white">
    <div class="mx-auto grid max-w-[1440px] gap-10 px-4 py-16 sm:grid-cols-2 lg:grid-cols-[1.5fr_1fr_1fr_1fr]">
        <div class="space-y-6">
            @if ($phone)
                <div class="flex gap-4"><x-icon name="phone" class="mt-1 size-6" /><div><p class="text-lg">Call Now</p><a href="{{ $tel }}" class="text-xl font-semibold text-orange underline">{{ $phone }}</a></div></div>
            @endif
            @if ($settings['email'] ?? null)
                <div class="flex gap-4"><x-icon name="mail" class="mt-1 size-6" /><div><p class="text-lg">Email</p><a href="mailto:{{ $settings['email'] }}" class="break-all font-medium">{{ $settings['email'] }}</a></div></div>
            @endif
            @if ($settings['address'] ?? null)
                <div class="flex gap-4"><x-icon name="pin" class="mt-1 size-6" /><div><p class="text-lg">Address</p><p class="max-w-xs">{{ $settings['address'] }}</p></div></div>
            @endif
        </div>
        @foreach (['footer_quick' => 'Quick Links', 'footer_support' => 'Supports'] as $menu => $heading)
            <nav aria-label="{{ $heading }}">
                <p class="text-xl font-bold">{{ $heading }}</p>
                <ul class="mt-4 space-y-3">
                    @foreach ($menus->get($menu, collect()) as $link)
                        <li><a href="{{ $link->url }}" class="inline-block py-1 font-medium hover:text-orange">{{ $link->label }}</a></li>
                    @endforeach
                </ul>
            </nav>
        @endforeach
        <div><x-img :src="$settings['logo'] ?? '/images/site/logo.webp'" :alt="$settings['brand_name'] ?? 'Go Rail Travel'" class="h-auto w-56" /></div>
    </div>
    {{-- Bottom bar: copyright and legal links. The extra bottom padding keeps it clear of the fixed quote bar. --}}
    <div class="border-t border-white/15 bg-[#031526] px-4 pb-28 pt-6 text-sm text-white/80 sm:pb-24">
        <div class="mx-auto flex max-w-[1440px] flex-col items-center justify-between gap-3 text-center sm:flex-row sm:text-left">
            <p>&copy; {{ date('Y') }} {{ $settings['legal_name'] ?? null ?: 'GoRailTravel' }}. All rights reserved.</p>
            <ul class="flex flex-wrap items-center justify-center gap-x-6 gap-y-2 font-medium">
                <li><a href="/terms-and-conditions/" class="hover:text-orange">Terms and Conditions</a></li>
                <li><a href="/privacy-policy/" class="hover:text-orange">Privacy Policy</a></li>
                @if ($settings['facebook_url'] ?? null)<li><a href="{{ $settings['facebook_url'] }}" rel="noopener" target="_blank" class="hover:text-orange">Facebook<span class="sr-only"> (opens in a new tab)</span></a></li>@endif
            </ul>
        </div>
    </div>
</footer>
