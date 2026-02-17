<?php

namespace App\Modules\Prescription\Providers;

use App\Modules\Prescription\Services\PrescriptionAccessService;
use App\Modules\Prescription\Services\PrescriptionReviewService;
use App\Modules\Prescription\Services\PrescriptionUploadService;
use App\Support\Services\S3\PrescriptionS3Service;
use Illuminate\Support\ServiceProvider;

class PrescriptionServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(PrescriptionS3Service::class);
        $this->app->singleton(PrescriptionUploadService::class);
        $this->app->singleton(PrescriptionAccessService::class);
        $this->app->singleton(PrescriptionReviewService::class);
    }

    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__ . '/../Routes/api.php');
    }
}
