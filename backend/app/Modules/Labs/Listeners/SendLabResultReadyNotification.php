<?php

namespace App\Modules\Labs\Listeners;

use App\Modules\Labs\Events\LabResultReady;
use App\Modules\Labs\Notifications\LabResultReadyNotification;

class SendLabResultReadyNotification
{
    public function handle(LabResultReady $event): void
    {
        $event->booking->user->notify(new LabResultReadyNotification($event->booking));
    }
}
