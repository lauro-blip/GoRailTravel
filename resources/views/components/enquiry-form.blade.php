@props(['form' => 'quote', 'id' => null, 'context' => [], 'submit' => 'Submit enquiry', 'only' => null, 'needed' => [], 'stepShow' => null, 'compact' => false])
@php
    use App\Services\Recaptcha;
    use App\Support\Enquiries;
    use App\Support\Phone;

    $id ??= 'f-'.$form;
    $mine = old('form_id') === $id;
    $value = fn (string $key, $default = null) => $mine ? old($key, $default) : ($context[$key] ?? $default);
    $input = 'mt-1 w-full rounded-md border border-black/15 bg-[#faf9f6] px-3 '.($compact ? 'py-1.5' : 'py-2.5').' font-sans text-base font-normal normal-case tracking-normal text-ink';
    $label = 'block font-bold uppercase text-navy '.($compact ? 'text-[11px] tracking-wide sm:text-xs sm:tracking-wider' : 'text-xs tracking-wider');
    $short = in_array($form, Enquiries::SHORT_FORMS, true);
    $enabled = Recaptcha::enabled();

    // The popup form is compact so that it fits the screen without scrolling.
    $fields = $only ?? Enquiries::fields($form);
@endphp
<form method="post" action="{{ route('enquiry.store') }}" id="{{ $id }}" {{ $attributes->merge(['class' => 'text-left']) }} novalidate>
    @csrf
    <input type="hidden" name="form" value="{{ $form }}">
    <input type="hidden" name="form_id" value="{{ $id }}">
    <input type="hidden" name="page_url" value="{{ rtrim(url()->current(), '/').'/' }}">
    @foreach (['package_id', 'country_id', 'city_id', 'region_id'] as $key)
        <input type="hidden" name="{{ $key }}" value="{{ $value($key) }}" data-context="{{ $key }}">
    @endforeach
    <div class="absolute -left-[9999px]" aria-hidden="true">
        <label>Leave this empty <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
    </div>

    {{ $slot }}
    {{-- In the hero quiz the details appear only after the last question. --}}
    @if ($stepShow)<div x-show="{{ $stepShow }}" @unless ($mine) x-cloak @endunless>@endif
    @if ($mine && $errors->any())
        <div class="mb-4 rounded-md border border-red-300 bg-red-50 p-3 text-sm text-red-800" role="alert" tabindex="-1">
            <p class="font-bold">Please check the following:</p>
            <ul class="list-disc pl-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif
    <noscript><p class="mb-4 rounded-md bg-amber/20 p-3 text-sm">This form needs JavaScript for its security check. Please call or email us instead.</p></noscript>

    <div class="grid {{ $compact ? 'grid-cols-2 gap-x-3 gap-y-1.5 sm:grid-cols-6 sm:gap-y-2.5' : 'gap-4 sm:grid-cols-2' }}">
        @foreach ([['first_name', 'First name', 'given-name'], ['last_name', 'Last name', 'family-name']] as [$name, $text, $auto])
            <label class="{{ $label }} {{ $compact ? 'sm:col-span-3' : '' }}">{{ $text }} *
                <input class="{{ $input }}" type="text" name="{{ $name }}" autocomplete="{{ $auto }}" maxlength="100" required value="{{ $value($name) }}" @if ($mine && $errors->has($name)) aria-invalid="true" @endif>
            </label>
        @endforeach
        <label class="{{ $label }} {{ $compact ? 'col-span-2 sm:col-span-3' : 'sm:col-span-2' }}">Email *
            <input class="{{ $input }}" type="email" name="email" autocomplete="email" required value="{{ $value('email') }}" @if ($mine && $errors->has('email')) aria-invalid="true" @endif>
        </label>
        @if ($compact)
            @php($short_codes = ['+1' => '+1 US / CA', '+61' => '+61 AU', '+1340' => '+1 340 USVI', '+44' => '+44 UK', '+353' => '+353 IE'])
            <div class="col-span-2 grid grid-cols-[6.75rem_1fr] gap-x-2 sm:col-span-3">
                <label class="{{ $label }}">Code *
                    <select class="{{ $input }}" name="country_code" required>
                        @foreach (Phone::CODES as $code => $text)<option value="{{ $code }}" title="{{ $text }}" @selected($value('country_code', '+1') === $code)>{{ $short_codes[$code] ?? $text }}</option>@endforeach
                    </select>
                </label>
                <label class="{{ $label }}">Phone *
                    <input class="{{ $input }}" type="tel" name="phone" autocomplete="tel-national" required value="{{ $value('phone') }}" @if ($mine && $errors->has('phone')) aria-invalid="true" @endif>
                </label>
            </div>
        @else
        <label class="{{ $label }} {{ $compact ? 'sm:col-span-2' : '' }}">Country code *
            <select class="{{ $input }}" name="country_code" required>
                @foreach (Phone::CODES as $code => $text)<option value="{{ $code }}" @selected($value('country_code', '+1') === $code)>{{ $text }}</option>@endforeach
            </select>
        </label>
        <label class="{{ $label }} ">Phone *
            <input class="{{ $input }}" type="tel" name="phone" autocomplete="tel-national" required value="{{ $value('phone') }}" @if ($mine && $errors->has('phone')) aria-invalid="true" @endif>
        </label>

        @endif

        @foreach ($fields as $name)
            @php([$text, $type] = Enquiries::FIELDS[$name])
            @if ($type === 'textarea')
                <label class="{{ $label }} {{ $compact ? 'col-span-2 sm:col-span-6' : 'sm:col-span-2' }}">{{ $short ? 'Your message *' : $text }}{{ in_array($name, $needed, true) ? ' *' : '' }}
                    <textarea class="{{ $input }}" name="{{ $name }}" rows="{{ $compact ? 2 : 4 }}" maxlength="3000" @required($short || in_array($name, $needed, true))>{{ $value($name) }}</textarea>
                </label>
            @elseif ($type === 'checkbox')
                <label class="flex items-center gap-2 self-end pb-3 text-sm text-ink">
                    <input type="checkbox" name="{{ $name }}" value="1" class="size-4" @checked($value($name))> {{ $text }}
                </label>
            @else
                <label class="{{ $label }} {{ $compact ? ($name === 'countries' ? 'hidden' : ($name === 'nights' ? 'hidden sm:col-span-2 sm:block' : 'sm:col-span-2')) : '' }}">{{ $form === 'contact' && $name === 'countries' ? 'Would you like to visit?' : $text }}{{ in_array($name, $needed, true) ? ' *' : '' }}
                    @if (is_array($type) || $type === 'styles' || $name === 'countries')
                        @php($choices = is_array($type) ? $type : ($type === 'styles' ? ($travelStyles ?? []) : ($tourCountries ?? [])))
                        <select class="{{ $input }}" name="{{ $name }}">
                            <option value="">Please choose</option>
                            @foreach ($choices as $choice)<option @selected($value($name) === $choice)>{{ $choice }}</option>@endforeach
                        </select>
                    @else
                        <input class="{{ $input }}" type="{{ $type }}" name="{{ $name }}" value="{{ $value($name) }}" @if ($type === 'date') min="{{ now()->toDateString() }}" @endif>
                    @endif
                </label>
            @endif
        @endforeach
    </div>

    <label class="flex items-start gap-3 text-xs text-ink {{ $compact ? 'mt-2 text-[11px] leading-[14px] sm:text-xs sm:leading-4' : 'mt-4 leading-5' }}">
        <input type="checkbox" name="consent" value="1" required class="mt-1 size-4 shrink-0">
        <span>{!! str_replace(
            ['Terms and Conditions', 'Privacy Policy'],
            ['<a class="text-blue underline" href="/terms-and-conditions/" target="_blank" rel="noopener">Terms and Conditions</a>', '<a class="text-blue underline" href="/privacy-policy/" target="_blank" rel="noopener">Privacy Policy</a>'],
            e(Enquiries::consentText())
        ) !!} *</span>
    </label>

    <div class="{{ $compact ? 'mt-2 sm:flex sm:items-center sm:gap-4' : '' }}">
        @if ($enabled)
            <div class="{{ $compact ? 'sm:shrink-0' : 'mt-4' }} min-h-[78px] max-w-full overflow-x-auto" x-data x-captcha data-sitekey="{{ config('services.recaptcha.site_key') }}"></div>
        @else
            <p class="mt-4 rounded-md bg-amber/20 p-3 text-sm">Online enquiries are not switched on yet. Please call or email us.</p>
        @endif

        <button type="submit" class="btn-primary {{ $compact ? 'mt-2 py-2.5 sm:mt-0 sm:flex-1' : 'mt-4 py-3.5' }} w-full uppercase tracking-widest disabled:cursor-not-allowed disabled:opacity-50" @disabled(! $enabled)>{{ $submit }}</button>
    </div>
    @if ($stepShow)</div>@endif
</form>
