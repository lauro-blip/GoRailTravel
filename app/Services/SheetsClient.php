<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/** Sends one row to the Google Sheet web app (Apps Script). OFF whenever the URL or secret in .env is empty. */
class SheetsClient
{
    public static function configured(): bool
    {
        return filled(config('services.sheets.url')) && filled(config('services.sheets.secret'));
    }

    /**
     * Appends the row to the tab (created on first use; new columns are added automatically).
     * Rows carrying an "Enquiry ID" already in the tab are not added twice, so retries are safe.
     *
     * @param  array<string, string|null>  $row  column name => value
     */
    public function send(string $tab, array $row): void
    {
        if (! self::configured()) {
            throw new RuntimeException('The Google Sheet is not configured: set GOOGLE_SHEET_WEBHOOK_URL and GOOGLE_SHEET_SECRET in .env.');
        }

        $response = Http::asJson()->timeout(25)->post((string) config('services.sheets.url'), [
            'secret' => config('services.sheets.secret'),
            'tab' => $tab,
            'row' => $row,
        ]);

        if (! $response->successful()) {
            throw new RuntimeException('Google Sheet web app answered HTTP '.$response->status().'.');
        }
        $json = $response->json();
        if (! is_array($json)) {
            throw new RuntimeException('Google Sheet web app did not answer with JSON. Check the URL is the /exec web app address and access is set to "Anyone".');
        }
        if (empty($json['ok'])) {
            throw new RuntimeException('Google Sheet web app refused the row: '.($json['error'] ?? 'unknown error'));
        }
    }
}
