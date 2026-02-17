<?php

namespace App\Modules\Realtime\Listeners;

use App\Modules\Prescription\Events\PrescriptionRejected;
use App\Modules\Prescription\Events\PrescriptionReuploadRequested;
use App\Modules\Prescription\Events\PrescriptionVerified;
use App\Modules\Realtime\Models\EventOutbox;
use App\Modules\Realtime\Services\EventOutboxService;
use Illuminate\Events\Dispatcher;

class PushRxReviewToOutbox
{
    public function __construct(private EventOutboxService $outbox) {}

    public function subscribe(Dispatcher $events): array
    {
        return [
            PrescriptionVerified::class => 'handleVerified',
            PrescriptionRejected::class => 'handleRejected',
            PrescriptionReuploadRequested::class => 'handleReuploadRequested',
        ];
    }

    public function handleVerified(PrescriptionVerified $event): void
    {
        $this->push($event->prescription, 'approved', []);
    }

    public function handleRejected(PrescriptionRejected $event): void
    {
        $this->push($event->prescription, 'rejected', ['reason' => $event->reason]);
    }

    public function handleReuploadRequested(PrescriptionReuploadRequested $event): void
    {
        $this->push($event->prescription, 'reupload_requested', ['notes' => $event->notes]);
    }

    private function push($prescription, string $action, array $extra): void
    {
        $order = $prescription->order;
        $payload = array_merge([
            'prescription_id' => $prescription->id,
            'action' => $action,
        ], $extra);
        if ($order) {
            $payload['order_id'] = $order->id;
            $this->outbox->pushToOrder($order->id, EventOutbox::EVENT_RX_REVIEW_UPDATED, $payload);
            $this->outbox->pushToUser($order->user_id, EventOutbox::EVENT_RX_REVIEW_UPDATED, $payload);
        } else {
            $this->outbox->pushToUser($prescription->user_id, EventOutbox::EVENT_RX_REVIEW_UPDATED, $payload);
        }
    }
}
