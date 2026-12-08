<?php

namespace App\Console\Commands;

use App\Services\GoHighLevel;
use Illuminate\Console\Command;
use Throwable;

class GhlTest extends Command
{
    protected $signature = 'ghl:test';

    protected $description = 'Check the GoHighLevel credentials without creating any contact';

    public function handle(GoHighLevel $ghl): int
    {
        try {
            $fields = $ghl->customFields();
        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $missing = array_diff(array_keys(GoHighLevel::fieldDefinitions()), array_keys($fields));
        $this->info('Connected. '.count($fields).' custom fields in the location.');
        if ($missing) {
            $this->warn(count($missing).' website fields are missing: run php artisan ghl:setup');
        }

        return self::SUCCESS;
    }
}
