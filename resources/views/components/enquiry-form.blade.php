@props(['form' => 'quote', 'id' => null, 'context' => [], 'submit' => 'Submit enquiry'])
@php
    use App\Services\Recaptcha;
    use App\Support\Enquiries;
    use App\Support\Phone;

    $id ??= 'f-'.$form;
    $mine = old('form_id') === $id;
    $value = fn (string $key, $default = null) => $mine ? old($key, $default) : ($context[$key] ?? $default);
    $input = 'mt-1 w-full rounded-md border border-black/15 bg-[#faf9f6] px-3 py-2.5 font-sans text-base font-normal normal-case tracking-normal text-ink';
    $label = 'block text-xs font-bold uppercase tracking-wider text-navy';
    $short = in_array($form, Enquiries::SHORT_FORMS, true);
    $enabled = Recaptcha::enabled();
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

    @if ($mine && $errors->any())
        <div class="mb-4 rounded-md border border-red-300 bg-red-50 p-3 text-sm text-red-800" role="alert" tabindex="-1">
            <p class="font-bold">Please check the following:</p>
            <ul class="list-disc pl-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif
    <noscript><p class="mb-4 rounded-md bg-amber/20 p-3 text-sm">This form needs JavaScript for its security check. Please call or email us instead.</p></noscript>

    <div class="grid gap-4 sm:grid-cols-2">
        @foreach ([['first_name', 'First name', 'given-name'], ['last_name', 'Last name', 'family-name']] as [$name, $text, $auto])
            <label class="{{ $label }}">{{ $text }} *
                <input class="{{ $input }}" type="text" name="{{ $name }}" autocomplete="{{ $auto }}" maxlength="100" required value="{{ $value($name) }}" @if ($mine && $errors->has($name)) aria-invalid="true" @endif>
            </label>
        @endforeach
        <label class="{{ $label }} sm:col-span-2">Email *
            <input class="{{ $input }}" type="email" name="email" autocomplete="email" required value="{{ $value('email') }}" @if ($mine && $errors->has('email')) aria-invalid="true" @endif>
        </label>
        <label class="{{ $label }}">Country code *
            <select class="{{ $input }}" name="country_code" required>
                @foreach (Phone::CODES as $code => $text)<option value="{{ $code }}" @selected($value('country_code', '+1') === $code)>{{ $text }}</option>@endforeach
            </select>
        </label>
        <label class="{{ $label }}">Phone *
            <input class="{{ $input }}" type="tel" name="phone" autocomplete="tel-national" required value="{{ $value('phone') }}" @if ($mine && $errors->has('phone')) aria-invalid="true" @endif>
        </label>

        @foreach (Enquiries::fields($form) as $name)
            @php([$text, $type] = Enquiries::FIELDS[$name])
            @if ($type === 'textarea')
                <label class="{{ $label }} sm:col-span-2">{{ $short ? 'Your message *' : $text }}
                    <textarea class="{{ $input }}" name="{{ $name }}" rows="4" maxlength="3000" @required($short)>{{ $value($name) }}</textarea>
                </label>
            @elseif ($type === 'checkbox')
                <label class="flex items-center gap-2 self-end pb-3 text-sm text-ink">
                    <input type="checkbox" name="{{ $name }}" value="1" class="size-4" @checked($value($name))> {{ $text }}
                </label>
            @else
                <label class="{{ $label }}">{{ $text }}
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

    <label class="mt-4 flex items-start gap-3 text-xs leading-5 text-ink">
        <input type="checkbox" name="consent" value="1" required class="mt-1 size-4 shrink-0">
        <span>{!! str_replace(
            ['Terms and Conditions', 'Privacy Policy'],
            ['<a class="text-blue underline" href="/terms-and-conditions/" target="_blank" rel="noopener">Terms and Conditions</a>', '<a class="text-blue underline" href="/privacy-policy/" target="_blank" rel="noopener">Privacy Policy</a>'],
            e(Enquiries::consentText())
        ) !!} *</span>
    </label>

    @if ($enabled)
        <div class="mt-4 min-h-[78px] max-w-full overflow-x-auto" x-data x-captcha data-sitekey="{{ config('services.recaptcha.site_key') }}"></div>
    @else
        <p class="mt-4 rounded-md bg-amber/20 p-3 text-sm">Online enquiries are not switched on yet. Please call or email us.</p>
    @endif

    <button type="submit" class="btn-primary mt-4 w-full py-3.5 uppercase tracking-widest disabled:cursor-not-allowed disabled:opacity-50" @disabled(! $enabled)>{{ $submit }}</button>
</form>
