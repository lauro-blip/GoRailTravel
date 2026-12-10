@php($enabled = \App\Services\Recaptcha::enabled())
<section class="bg-[#f6f4ef] px-4 py-14 text-center text-navy" id="newsletter">
    <p class="eyebrow">Stay connected on special offers</p>
    <h2 class="mt-2 font-display text-3xl font-bold md:text-4xl">Subscribe to Our Newsletter Today!</h2>
    @if (session('subscribed'))
        <p class="mt-5 font-semibold" role="status">Thank you, you are on the list.</p>
    @else
        <form method="post" action="{{ route('subscribe') }}" class="mx-auto mt-6 max-w-xl" novalidate>
            @csrf
            <div class="absolute -left-[9999px]" aria-hidden="true">
                <label>Leave this empty <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
            </div>
            @if ($errors->newsletter->any())
                <p class="mb-3 rounded-md border border-red-300 bg-red-50 p-3 text-sm text-red-800" role="alert">{{ $errors->newsletter->first() }}</p>
            @endif
            <div class="flex flex-wrap gap-2">
                <label class="min-w-[220px] flex-1">
                    <span class="sr-only">Email address</span>
                    <input type="email" name="newsletter_email" value="{{ old('newsletter_email') }}" required autocomplete="email" placeholder="Enter email address" class="w-full rounded-md border border-black/15 bg-white px-3 py-2.5 text-ink">
                </label>
                <button type="submit" class="btn-primary px-8 disabled:cursor-not-allowed disabled:opacity-50" @disabled(! $enabled)>Subscribe</button>
            </div>
            @if ($enabled)
                <div class="mt-4 flex min-h-[78px] justify-center overflow-x-auto" x-data x-captcha data-sitekey="{{ config('services.recaptcha.site_key') }}"></div>
            @else
                <p class="mt-3 text-sm text-muted">Sign-up is not switched on yet.</p>
            @endif
        </form>
    @endif
</section>
