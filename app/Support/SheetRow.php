<?php

namespace App\Support;

use App\Http\Middleware\CaptureAttribution;
use App\Models\Enquiry;

/** The Google Sheet tab name and the row (every stored field) for an enquiry. One tab per form. */
class SheetRow
{
    public static function tab(Enquiry $e): string
    {
        return Enquiries::FORMS[$e->form] ?? ucfirst((string) $e->form);
    }

    /** @return array<string, string> column name => value, in sheet column order */
    public static function row(Enquiry $e): array
    {
        $e->loadMissing('package', 'country', 'city', 'region');

        $row = [
            'Enquiry ID' => (string) $e->id,
            'Submitted At' => $e->created_at?->format('Y-m-d H:i:s'),
            'Form' => self::tab($e),
            'Status' => $e->status,
            'First Name' => $e->first_name,
            'Last Name' => $e->last_name,
            'Email' => $e->email,
            'Phone' => $e->phone,
            'Package' => $e->package?->title,
            'Country' => $e->country?->name,
            'City' => $e->city?->name,
            'Region' => $e->region?->name,
            'Page URL' => $e->page_url,
        ];

        foreach (($e->answers ?? []) as $key => $value) {
            $label = Enquiries::FIELDS[$key][0] ?? $key;
            $row[$label] = is_bool($value) ? ($value ? 'Yes' : 'No') : (is_array($value) ? implode(', ', $value) : (string) $value);
        }

        $row += [
            'Consent Given' => $e->consent ? 'Yes' : 'No',
            'Consent Timestamp' => $e->consented_at?->format('Y-m-d H:i:s'),
            'Consent Text Version' => $e->consent_version,
            'Consent Text' => $e->consent_text,
            'IP Address' => $e->ip_address,
            'User Agent' => $e->user_agent,
        ];

        $first = $e->first_touch ?? [];
        $latest = $e->latest_touch ?? $first;
        foreach (array_merge(CaptureAttribution::KEYS, ['referrer', 'landing_page']) as $key) {
            $row[$key.'_first'] = $first[$key] ?? null;
            $row[$key.'_latest'] = $latest[$key] ?? null;
        }

        return array_map(fn ($v) => $v === null ? '' : (string) $v, $row);
    }
}
