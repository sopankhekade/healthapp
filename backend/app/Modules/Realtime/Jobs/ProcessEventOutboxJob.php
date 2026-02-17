<?php

namespace App\Modules\Realtime\Jobs;

use App\Modules\Realtime\Events\RealtimeOutboxEvent;
use App\Modules\Realtime\Models\EventOutbox;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;

/**
 * Process unsent event_outbox and order_events_outbox rows: broadcast via Reverb and queue FCM, then mark sent_at.
 */
class ProcessEventOutboxJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function __construct(
        private int $batchSize = 50
    ) {}

    public function handle(): void
    {
        $this->processEventOutbox();
        $this->processOrderEventsOutbox();
    }

    private function processEventOutbox(): void
    {
        $rows = EventOutbox::query()->unsent()->orderBy('id')->limit($this->batchSize)->get();
        foreach ($rows as $row) {
            DB::transaction(function () use ($row) {
                $event = new RealtimeOutboxEvent(
                    $row->channel_type,
                    $row->channel_key,
                    $row->event_type,
                    $row->payload
                );
                broadcast($event);
                SendFcmPushJob::dispatch($row->channel_type, $row->channel_key, $row->event_type, $row->payload);
                $row->update(['sent_at' => now()]);
            });
        }
    }

    private function processOrderEventsOutbox(): void
    {
        if (! \Illuminate\Support\Facades\Schema::hasTable('order_events_outbox')) {
            return;
        }
        $rows = DB::table('order_events_outbox')->whereNull('sent_at')->orderBy('id')->limit($this->batchSize)->get();
        foreach ($rows as $row) {
            $order = DB::table('orders')->where('id', $row->order_id)->first();
            if (! $order) {
                DB::table('order_events_outbox')->where('id', $row->id)->update(['sent_at' => now()]);
                continue;
            }
            $payload = is_string($row->payload) ? (json_decode($row->payload, true) ?? []) : (array) $row->payload;
            $eventType = $row->event_type ?? 'OrderStatusUpdated';
            $eventOrder = new RealtimeOutboxEvent('order', (string) $row->order_id, $eventType, $payload);
            broadcast($eventOrder);
            $eventUser = new RealtimeOutboxEvent('user', (string) $order->user_id, $eventType, $payload);
            broadcast($eventUser);
            SendFcmPushJob::dispatch('user', (string) $order->user_id, $eventType, $payload);
            DB::table('order_events_outbox')->where('id', $row->id)->update(['sent_at' => now()]);
        }
    }
}
