<?php

namespace App\Jobs;

use App\Models\Enquiry;
use App\Services\SheetsClient;
use App\Support\SheetRow;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/** Appends the enquiry to the Google Sheet. Never blocks or fails the enquiry itself: problems are recorded on it and can be retried. */
class SyncEnquiryToSheet implements ShouldQueue
{
    use Queueable;

    public int $tries = 4;

    public function __construct(public int $enquiryId) {}

    /** @return list<int> seconds between attempts */
    public function backoff(): array
    {
        return [60, 300, 1800];
    }

    public function handle(SheetsClient $sheets): void
    {
        $enquiry = Enquiry::find($this->enquiryId);
        if (! $enquiry) {
            return;
        }
        if (! SheetsClient::configured()) {
            $enquiry->update(['sheet_status' => 'disabled']);

            return;
        }

        try {
            $sheets->send(SheetRow::tab($enquiry), SheetRow::row($enquiry));
            $enquiry->update(['sheet_status' => 'synced', 'sheet_error' => null, 'sheet_synced_at' => now()]);
        } catch (Throwable $e) {
            $enquiry->update(['sheet_status' => 'failed', 'sheet_error' => Str::limit($e->getMessage(), 1000)]);
            Log::warning("Google Sheet sync failed for enquiry {$enquiry->id}: ".Str::limit($e->getMessage(), 500));
            throw $e;
        }
    }

    /** Queues the sync without ever letting a sheet problem reach the visitor. */
    public static function queueFor(Enquiry $enquiry): void
    {
        if (! SheetsClient::configured()) {
            $enquiry->update(['sheet_status' => 'disabled']);

            return;
        }
        $enquiry->update(['sheet_status' => 'pending']);

        try {
            self::dispatch($enquiry->id);
        } catch (Throwable $e) {
            report($e);
        }
    }
}
