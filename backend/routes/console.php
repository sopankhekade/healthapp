<?php

use App\Modules\Labs\Jobs\GenerateLabSlotsJob;
use App\Modules\Payments\Jobs\ReconcileStuckPaymentsJob;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::job(new ReconcileStuckPaymentsJob(30))->everyFifteenMinutes();

Schedule::job(new GenerateLabSlotsJob(14))->dailyAt('00:05');
