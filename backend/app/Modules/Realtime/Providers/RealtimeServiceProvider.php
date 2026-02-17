<?php

namespace App\Modules\Realtime\Providers;

use App\Modules\Labs\Events\LabBookingCreated;
use App\Modules\Labs\Events\LabResultReady;
use App\Modules\Orders\Events\OrderStatusChanged;
use App\Modules\Realtime\Jobs\ProcessEventOutboxJob;
use App\Modules\Realtime\Listeners\PushLabBookingToOutbox;
use App\Modules\Realtime\Listeners\PushLabResultReadyToOutbox;
use App\Modules\Realtime\Listeners\PushOrderStatusToOutbox;
use App\Modules\Realtime\Listeners\PushRxReviewToOutbox;
use App\Modules\Realtime\Services\EventOutboxService;
use App\Modules\Realtime\Services\FcmService;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\ServiceProvider;

class RealtimeServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(EventOutboxService::class);
        $this->app->singleton(FcmService::class);
    }

    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__ . '/../Routes/api.php');
        Broadcast::routes(['middleware' => ['auth:sanctum']]);
        Event::listen(OrderStatusChanged::class, PushOrderStatusToOutbox::class);
        Event::subscribe(PushRxReviewToOutbox::class);
        Event::listen(LabBookingCreated::class, PushLabBookingToOutbox::class);
        Event::listen(LabResultReady::class, PushLabResultReadyToOutbox::class);

        Schedule::job(new ProcessEventOutboxJob(50))->everyMinute();
    }
}
