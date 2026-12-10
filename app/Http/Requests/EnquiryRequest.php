<?php

namespace App\Http\Requests;

use App\Services\Recaptcha;
use App\Support\Enquiries;
use App\Support\Phone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class EnquiryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $clean = fn ($value) => is_string($value) ? trim(strip_tags($value)) : $value;
        $this->merge(array_map($clean, $this->only(['first_name', 'last_name', 'email', 'countries', 'destinations', 'message'])));
    }

    public function rules(): array
    {
        $rules = [
            'form' => ['required', Rule::in(array_keys(Enquiries::FORMS))],
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email:rfc', 'max:190'],
            'country_code' => ['required', Rule::in(array_keys(Phone::CODES))],
            'phone' => ['required', 'string', 'max:30'],
            'consent' => ['accepted'],
            'package_id' => ['nullable', 'integer', Rule::exists('packages', 'id')->where('is_published', true)],
            'country_id' => ['nullable', 'integer', 'exists:countries,id'],
            'city_id' => ['nullable', 'integer', 'exists:cities,id'],
            'region_id' => ['nullable', 'integer', 'exists:regions,id'],
            'page_url' => ['nullable', 'string', 'max:2000'],
        ];

        foreach (Enquiries::FIELDS as $key => [, $type]) {
            $rules[$key] = match (true) {
                is_array($type) => ['nullable', Rule::in($type)],
                $type === 'date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:today'],
                $type === 'checkbox' => ['nullable', 'boolean'],
                $type === 'textarea' => ['nullable', 'string', 'max:3000'],
                default => ['nullable', 'string', 'max:300'],
            };
        }
        if (in_array($this->input('form'), Enquiries::SHORT_FORMS, true)) {
            $rules['message'] = ['required', 'string', 'max:3000'];
        }

        // The hero quiz asked for these two as well.
        if ($this->input('form_id') === 'quiz') {
            $rules['departure_date'] = ['required', 'date_format:Y-m-d', 'after_or_equal:today'];
            $rules['message'] = ['required', 'string', 'max:3000'];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'consent.accepted' => 'Please tick the box to agree before sending your enquiry.',
            'departure_date.after_or_equal' => 'The travel date cannot be in the past.',
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($this->filled('phone') && ! Phone::e164($this->input('country_code'), $this->input('phone'))) {
                $validator->errors()->add('phone', 'Please enter a valid phone number.');
            }
            // Checked last, and only for an otherwise valid form: each token can be used once.
            if ($validator->errors()->isEmpty() && ! app(Recaptcha::class)->passes($this->input('g-recaptcha-response'), $this->ip())) {
                $validator->errors()->add('captcha', 'Please complete the "I\'m not a robot" check and try again.');
            }
        }];
    }
}
