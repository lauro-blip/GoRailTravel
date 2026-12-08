<?php

namespace App\Console\Commands;

use App\Services\GoHighLevel;
use Illuminate\Console\Command;
use Throwable;

class GhlSetup extends Command
{
    protected $signature = 'ghl:setup';

    protected $description = 'Create the GoHighLevel custom fields the website needs (safe to run again)';

    public function handle(GoHighLevel $ghl): int
    {
        try {
            $created = $ghl->createMissingFields();
        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        foreach ($created as $name) {
            $this->line('Created: '.$name);
        }
        $this->info(count($created).' fields created; '.(count(GoHighLevel::fieldDefinitions()) - count($created)).' already existed.');

        return self::SUCCESS;
    }
}
