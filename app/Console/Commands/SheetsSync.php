<?php

namespace App\Console\Commands;

use App\Jobs\SyncEnquiryToSheet;
use App\Models\Enquiry;
use App\Services\SheetsClient;
use Illuminate\Console\Command;

class SheetsSync extends Command
{
    protected $signature = 'sheets:sync {--all : Send every enquiry, not only those not yet in the sheet}';

    protected $description = 'Add earlier enquiries to the Google Sheet (rows already there are skipped)';

    public function handle(): int
    {
        if (! SheetsClient::configured()) {
            $this->error('Set GOOGLE_SHEET_WEBHOOK_URL and GOOGLE_SHEET_SECRET in .env first.');

            return self::FAILURE;
        }

        $count = 0;
        Enquiry::query()->when(! $this->option('all'), fn ($q) => $q->where('sheet_status', '!=', 'synced'))->orderBy('id')
            ->each(function (Enquiry $enquiry) use (&$count) {
                SyncEnquiryToSheet::dispatchSync($enquiry->id);
                $count++;
            });
        $this->info("Sent {$count} enquiries.");

        return self::SUCCESS;
    }
}
