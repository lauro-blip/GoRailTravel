<?php

namespace App\Services;

use App\Models\Enquiry;
use App\Support\Enquiries;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/** GoHighLevel (LeadConnector) API v2: contact upsert by email with custom fields. */
class GoHighLevel
{
    private const BASE = 'https://services.leadconnectorhq.com';

    private const VERSION = '2021-07-28';

    public static function enabled(): bool
    {
        return filled(config('services.ghl.token')) && filled(config('services.ghl.location_id'));
    }

    /** Custom field name => data type. */
    public static function fieldDefinitions(): array
    {
        $fields = [
            'GRT Form' => 'TEXT',
            'GRT Package' => 'TEXT',
            'GRT Destination' => 'TEXT',
            'GRT Page URL' => 'TEXT',
            'GRT Consent' => 'TEXT',
            'GRT Consent Text' => 'LARGE_TEXT',
            'GRT Consent Version' => 'TEXT',
            'GRT Consent Time' => 'TEXT',
            'GRT Consent IP' => 'TEXT',
            'GRT Consent User Agent' => 'LARGE_TEXT',
        ];
        foreach (Enquiries::FIELDS as $key => $definition) {
            $fields[self::answerName($key)] = $key === 'message' ? 'LARGE_TEXT' : 'TEXT';
        }
        foreach (['First', 'Latest'] as $touch) {
            foreach (['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'gclid', 'gbraid', 'wbraid', 'referrer', 'landing_page'] as $key) {
                $fields["GRT {$touch} {$key}"] = 'TEXT';
            }
        }

        return $fields;
    }

    private static function answerName(string $key): string
    {
        return 'GRT '.ucwords(str_replace('_', ' ', $key));
    }

    private function client(): PendingRequest
    {
        if (! self::enabled()) {
            throw new RuntimeException('GoHighLevel is not configured: set GHL_API_TOKEN and GHL_LOCATION_ID in .env.');
        }

        return Http::baseUrl(self::BASE)
            ->withToken(config('services.ghl.token'))
            ->withHeaders(['Version' => self::VERSION])
            ->acceptJson()
            ->timeout(20)
            ->throw();
    }

    private function location(): string
    {
        return config('services.ghl.location_id');
    }

    /** @return array<string, string> field name => id */
    public function customFields(): array
    {
        return collect($this->client()->get("/locations/{$this->location()}/customFields")->json('customFields', []))
            ->pluck('id', 'name')->all();
    }

    /** Creates any missing custom fields. @return list<string> names created */
    public function createMissingFields(): array
    {
        $existing = $this->customFields();
        $created = [];

        foreach (self::fieldDefinitions() as $name => $type) {
            if (! isset($existing[$name])) {
                $this->client()->post("/locations/{$this->location()}/customFields", ['name' => $name, 'dataType' => $type, 'model' => 'contact']);
                $created[] = $name;
            }
        }
        Cache::forget('ghl.fields');

        return $created;
    }

    public function payload(Enquiry $enquiry, array $fieldIds): array
    {
        $values = [
            'GRT Form' => Enquiries::FORMS[$enquiry->form] ?? $enquiry->form,
            'GRT Package' => $enquiry->package?->title,
            'GRT Destination' => $enquiry->city?->name ?? $enquiry->country?->name ?? $enquiry->region?->name,
            'GRT Page URL' => $enquiry->page_url,
            'GRT Consent' => $enquiry->consent ? 'Yes' : 'No',
            'GRT Consent Text' => $enquiry->consent_text,
            'GRT Consent Version' => $enquiry->consent_version,
            'GRT Consent Time' => $enquiry->consented_at?->toIso8601String(),
            'GRT Consent IP' => $enquiry->ip_address,
            'GRT Consent User Agent' => $enquiry->user_agent,
        ];
        foreach ($enquiry->answers ?? [] as $key => $value) {
            $values[self::answerName($key)] = is_bool($value) ? ($value ? 'Yes' : 'No') : $value;
        }
        foreach (['First' => $enquiry->first_touch, 'Latest' => $enquiry->latest_touch] as $label => $touch) {
            foreach ($touch ?? [] as $key => $value) {
                $values["GRT {$label} {$key}"] = $value;
            }
        }

        $custom = [];
        foreach ($values as $name => $value) {
            if (filled($value) && isset($fieldIds[$name])) {
                $custom[] = ['id' => $fieldIds[$name], 'field_value' => (string) $value];
            }
        }

        return array_filter([
            'locationId' => config('services.ghl.location_id'),
            'firstName' => $enquiry->first_name,
            'lastName' => $enquiry->last_name,
            'email' => $enquiry->email,
            'phone' => $enquiry->phone,
            'source' => 'Go Rail Travel website',
            'customFields' => $custom,
        ]);
    }

    /** @return string the contact id */
    public function upsert(Enquiry $enquiry): string
    {
        $fields = Cache::remember('ghl.fields', 3600, fn () => $this->customFields());
        $id = $this->client()->post('/contacts/upsert', $this->payload($enquiry, $fields))->json('contact.id');

        if (blank($id)) {
            throw new RuntimeException('GoHighLevel did not return a contact id.');
        }

        // Tags are added separately: sending them with an upsert would replace the contact's existing ones.
        $this->client()->post("/contacts/{$id}/tags", ['tags' => ['website enquiry', $enquiry->form]]);

        return $id;
    }
}
