<?php

namespace App\Modules\Labs\Providers;

use App\Modules\Labs\Console\GenerateLabSlotsCommand;
use App\Modules\Labs\Events\LabResultReady;
use App\Modules\Labs\Listeners\SendLabResultReadyNotification;
use App\Modules\Labs\Services\LabBookingService;
use App\Modules\Labs\Services\LabReportService;
use App\Modules\Labs\Services\LabSlotGenerationService;
use App\Modules\Labs\Services\PhleboAssignmentService;
use App\Support\Services\S3\LabReportS3Service;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class LabsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(LabReportS3Service::class);
        $this->app->singleton(LabSlotGenerationService::class);
        $this->app->singleton(LabBookingService::class);
        $this->app->singleton(PhleboAssignmentService::class);
        $this->app->singleton(LabReportService::class);
    }

    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__ . '/../Routes/api.php');
        Event::listen(LabResultReady::class, SendLabResultReadyNotification::class);
        if ($this->app->runningInConsole()) {
            $this->commands([GenerateLabSlotsCommand::class]);
        }
    }
}
