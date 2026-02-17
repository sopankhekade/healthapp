<?php

namespace App\Modules\Labs\Console;

use App\Modules\Labs\Jobs\GenerateLabSlotsJob;
use Illuminate\Console\Command;

class GenerateLabSlotsCommand extends Command
{
    protected $signature = 'labs:generate-slots {--days=14} {--lab=}';

    protected $description = 'Generate lab slots for the next N days (optionally for one lab)';

    public function handle(): int
    {
        $days = (int) $this->option('days');
        $labId = $this->option('lab') ? (int) $this->option('lab') : null;
        GenerateLabSlotsJob::dispatchSync($days, $labId);
        $this->info('Lab slots generation completed.');
        return self::SUCCESS;
    }
}
