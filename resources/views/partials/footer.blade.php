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
                        <li><a href="{{ $link->url }}" class="font-medium hover:text-orange">{{ $link->label }}</a></li>
                    @endforeach
                </ul>
            </nav>
        @endforeach
        <div><x-img :src="$settings['logo'] ?? '/images/site/logo.webp'" :alt="$settings['brand_name'] ?? 'Go Rail Travel'" class="h-auto w-56" /></div>
    </div>
    <div class="flex items-center justify-center gap-4 bg-white px-4 py-4 pb-24 text-sm text-navy lg:pb-24">
        <span>&copy; {{ date('Y') }} {{ $settings['legal_name'] ?? null ?: 'GoRailTravel' }}</span>
        @if ($settings['facebook_url'] ?? null)<a href="{{ $settings['facebook_url'] }}" rel="noopener" target="_blank" class="font-semibold text-blue">Facebook</a>@endif
    </div>
</footer>
