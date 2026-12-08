<?php

namespace App\Jobs;

use App\Models\Enquiry;
use App\Services\GoHighLevel;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class SyncEnquiryToGhl implements ShouldQueue
{
    use Queueable;

    public int $tries = 4;

    public function __construct(public int $enquiryId) {}

    /** @return list<int> seconds between attempts */
    public function backoff(): array
    {
        return [60, 300, 1800];
    }

    public function handle(GoHighLevel $ghl): void
    {
        $enquiry = Enquiry::with('package', 'country', 'city', 'region')->find($this->enquiryId);
        if (! $enquiry) {
            return;
        }
        if (! GoHighLevel::enabled()) {
            $enquiry->update(['ghl_status' => 'disabled']);

            return;
        }

        try {
            $id = $ghl->upsert($enquiry);
            $enquiry->update(['ghl_status' => 'synced', 'ghl_contact_id' => $id, 'ghl_error' => null, 'ghl_synced_at' => now()]);
        } catch (Throwable $e) {
            $enquiry->update(['ghl_status' => 'failed', 'ghl_error' => Str::limit($e->getMessage(), 1000)]);
            Log::warning("GoHighLevel sync failed for enquiry {$enquiry->id}: ".Str::limit($e->getMessage(), 500));
            throw $e;
        }
    }

    /** Queues the sync without ever letting a CRM problem reach the visitor. */
    public static function queueFor(Enquiry $enquiry): void
    {
        if (! GoHighLevel::enabled()) {
            $enquiry->update(['ghl_status' => 'disabled']);

            return;
        }
        $enquiry->update(['ghl_status' => 'pending']);

        try {
            self::dispatch($enquiry->id);
        } catch (Throwable $e) {
            report($e);
        }
    }
}
